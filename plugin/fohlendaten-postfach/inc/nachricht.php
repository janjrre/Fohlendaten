<?php
defined( 'ABSPATH' ) || exit;

/**
 * Mails verstehen: Kopfzeilen, Aufbau, Texte und Anhänge. Alles, was hier ankommt, stammt von
 * Fremden. Texte werden deshalb erst bei der Ausgabe maskiert, HTML wird gesäubert und eingesperrt.
 */

/** Maskiert immer, auch „&amp;“. esc_html() und esc_attr() lassen vorhandene Maskierungen stehen. */
function fdp_h( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', true );
}

/** Kopfzeilen wie „=?utf-8?Q?Gr=C3=BC=C3=9Fe?=“ lesbar machen. */
function fdp_kopf( $text ) {
	$text = preg_replace( '/\r?\n[ \t]+/', ' ', (string) $text );
	// Zwischen zwei kodierten Stücken zählt Leerraum nicht.
	$text = preg_replace( '/(\?=)\s+(=\?)/', '$1$2', $text );
	$text = preg_replace_callback(
		'/(?:=\?[^?\s]+\?[bq]\?[^?]*\?=)+/i',
		function ( $treffer ) {
			preg_match_all( '/=\?([^?*\s]+)(?:\*[^?]*)?\?([bq])\?([^?]*)\?=/i', $treffer[0], $stuecke, PREG_SET_ORDER );
			$klar  = '';
			$bytes = '';
			$satz  = '';
			foreach ( $stuecke as $s ) {
				if ( $satz !== '' && strcasecmp( $satz, $s[1] ) !== 0 ) {
					$klar .= fdp_utf8( $bytes, $satz );
					$bytes = '';
				}
				$satz   = $s[1];
				// Erst zusammensetzen, dann umwandeln: Manche Programme trennen mitten im Umlaut.
				$bytes .= strtolower( $s[2] ) === 'b' ? base64_decode( $s[3] ) : quoted_printable_decode( str_replace( '_', ' ', $s[3] ) );
			}
			return $klar . fdp_utf8( $bytes, $satz );
		},
		$text
	);
	return trim( preg_replace( '/[\x00-\x1F\x7F]+/', ' ', fdp_utf8( $text ) ) );
}

/** Adressliste aus einem IMAP-ENVELOPE: Liste aus name und adresse. */
function fdp_adressen( $liste ) {
	$ergebnis = array();
	foreach ( is_array( $liste ) ? $liste : array() as $a ) {
		if ( is_array( $a ) && isset( $a[2], $a[3] ) && $a[2] !== '' && $a[3] !== '' ) {
			$ergebnis[] = array(
				'name'    => fdp_kopf( $a[0] ?? '' ),
				'adresse' => fdp_kopf( $a[2] . '@' . $a[3] ),
			);
		}
	}
	return $ergebnis;
}

function fdp_adresse_text( array $a ) {
	if ( $a['name'] === '' || $a['name'] === $a['adresse'] ) {
		return $a['adresse'];
	}
	$name = preg_match( '/[,;:<>@"()\\\\]/', $a['name'] ) ? '"' . str_replace( array( '\\', '"' ), '', $a['name'] ) . '"' : $a['name'];
	return $name . ' <' . $a['adresse'] . '>';
}

function fdp_umschlag( $e ) {
	$e = is_array( $e ) ? array_pad( $e, 10, null ) : array_fill( 0, 10, null );
	return array(
		'betreff' => fdp_kopf( is_string( $e[1] ) ? $e[1] : '' ),
		'von'     => fdp_adressen( $e[2] ),
		'antwort' => fdp_adressen( $e[4] ),
		'an'      => fdp_adressen( $e[5] ),
		'cc'      => fdp_adressen( $e[6] ),
		'bcc'     => fdp_adressen( $e[7] ),
		'id'      => is_string( $e[9] ) ? trim( $e[9] ) : '',
	);
}

/* ---------------------------------------------------------------------------
 * Aufbau
 * ------------------------------------------------------------------------- */

/** Angaben wie ( "charset" "utf-8" "filename*" "utf-8''Gr%C3%BC.pdf" ) als Tabelle, auch zerteilt. */
function fdp_angaben( $liste ) {
	$roh = array();
	for ( $i = 0; is_array( $liste ) && $i + 1 < count( $liste ); $i += 2 ) {
		if ( is_string( $liste[ $i ] ) && is_string( $liste[ $i + 1 ] ) ) {
			$roh[ strtolower( $liste[ $i ] ) ] = $liste[ $i + 1 ];
		}
	}
	$klar   = array();
	$stamme = array();
	foreach ( $roh as $name => $wert ) {
		if ( preg_match( '/^([^*]+)\*(\d+)?(\*)?$/', $name, $m ) ) {
			$stamme[ $m[1] ][ (int) ( $m[2] ?? 0 ) ] = array( $wert, ! isset( $m[2] ) || $m[2] === '' || isset( $m[3] ) );
		} else {
			$klar[ $name ] = fdp_kopf( $wert );
		}
	}
	foreach ( $stamme as $name => $stuecke ) {
		ksort( $stuecke );
		$satz  = '';
		$bytes = '';
		foreach ( array_values( $stuecke ) as $i => $s ) {
			list( $wert, $kodiert ) = $s;
			if ( $i === 0 && $kodiert && preg_match( "/^([^']*)'[^']*'(.*)$/s", $wert, $m ) ) {
				$satz = $m[1];
				$wert = $m[2];
			}
			$bytes .= $kodiert ? rawurldecode( $wert ) : $wert;
		}
		$klar[ $name ] = fdp_kopf( fdp_utf8( $bytes, $satz ) );
	}
	return $klar;
}

/** Alle Teile einer Mail. Hat der einzige Text einen Dateinamen, zählt er trotzdem als Text. */
function fdp_aufbau( $b ) {
	$teile = fdp_teile( $b );
	if ( ! in_array( true, array_column( $teile, 'text' ), true ) ) {
		foreach ( $teile as $i => $t ) {
			if ( in_array( $t['typ'], array( 'text/plain', 'text/html' ), true ) && $t['ablage'] !== 'attachment' ) {
				$teile[ $i ]['text'] = true;
				break;
			}
		}
	}
	return $teile;
}

/** Macht aus BODYSTRUCTURE eine flache Liste aller Teile mit ihren Nummern. */
function fdp_teile( $b, $nummer = '', $alternativ = false ) {
	if ( ! is_array( $b ) || ! $b ) {
		return array();
	}
	if ( is_array( $b[0] ) ) {
		$kinder = array();
		foreach ( $b as $k ) {
			if ( ! is_array( $k ) ) {
				break;
			}
			$kinder[] = $k;
		}
		$art   = strtolower( (string) ( $b[ count( $kinder ) ] ?? 'mixed' ) );
		$teile = array();
		foreach ( $kinder as $i => $k ) {
			$teile = array_merge( $teile, fdp_teile( $k, ( $nummer === '' ? '' : $nummer . '.' ) . ( $i + 1 ), $alternativ || $art === 'alternative' ) );
		}
		return $teile;
	}
	$b       = array_pad( $b, 12, null );
	$typ     = strtolower( (string) $b[0] . '/' . (string) $b[1] );
	$lage    = $b[ $typ === 'message/rfc822' ? 11 : ( strpos( $typ, 'text/' ) === 0 ? 9 : 8 ) ];
	$angaben = fdp_angaben( $b[2] );
	$ablage  = is_array( $lage ) ? strtolower( (string) ( $lage[0] ?? '' ) ) : '';
	$name    = ( is_array( $lage ) ? ( fdp_angaben( $lage[1] ?? null )['filename'] ?? '' ) : '' );
	$name    = $name !== '' ? $name : ( $angaben['name'] ?? '' );
	$text    = in_array( $typ, array( 'text/plain', 'text/html' ), true ) && $ablage !== 'attachment' && $name === '';
	if ( $name === '' && ! $text ) {
		$endung = array( 'message/rfc822' => 'Weitergeleitete Mail.eml', 'text/calendar' => 'Termin.ics', 'image/jpeg' => 'Bild.jpg', 'image/png' => 'Bild.png', 'application/pdf' => 'Dokument.pdf' );
		$name   = $endung[ $typ ] ?? 'Anhang ' . ( $nummer === '' ? '1' : $nummer );
	}
	return array( array(
		'nummer'      => $nummer === '' ? '1' : $nummer,
		'typ'         => $typ,
		'zeichensatz' => $angaben['charset'] ?? '',
		'kennung'     => is_string( $b[3] ) ? trim( $b[3], " <>\t" ) : '',
		'kodierung'   => strtolower( (string) $b[5] ),
		'groesse'     => (int) $b[6],
		'ablage'      => $ablage,
		'name'        => fdp_dateiname( $name ),
		'text'        => $text,
		'alternativ'  => $alternativ,
	) );
}

function fdp_dateiname( $name ) {
	$name = preg_replace( '/[\x00-\x1F\x7F\/\\\\:*?"<>|]+|[\x{200E}\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}]/u', '_', (string) $name );
	$name = trim( (string) $name, " .\t" );
	if ( mb_strlen( $name ) <= 150 ) {
		return $name;
	}
	$endung = preg_match( '/\.[A-Za-z0-9]{1,10}$/', $name, $m ) ? $m[0] : '';
	return mb_substr( $name, 0, 150 - strlen( $endung ) ) . $endung;
}

function fdp_entpacken( $inhalt, $kodierung ) {
	if ( $kodierung === 'base64' ) {
		return (string) base64_decode( $inhalt ); // Überspringt Zeilenumbrüche und fremde Zeichen selbst.
	}
	return $kodierung === 'quoted-printable' ? quoted_printable_decode( $inhalt ) : $inhalt;
}

function fdp_hat_anhang( array $teile ) {
	foreach ( $teile as $t ) {
		if ( ! $t['text'] && ! ( $t['kennung'] !== '' && $t['ablage'] !== 'attachment' ) ) {
			return true;
		}
	}
	return false;
}

/* ---------------------------------------------------------------------------
 * Text und HTML
 * ------------------------------------------------------------------------- */

/**
 * Lädt den lesbaren Inhalt einer Mail: 'html' (kann leer sein), 'text', 'anhaenge', 'gekuerzt'.
 */
function fdp_inhalt( FDP_Imap $imap, $uid, array $teile ) {
	$grenze   = 2 * MB_IN_BYTES;
	$html     = '';
	$text     = '';
	$anhaenge = array();
	$gekuerzt = false;
	$gelesen  = 0;
	$hat_html = false;
	foreach ( $teile as $t ) {
		if ( $t['text'] && $t['typ'] === 'text/html' ) {
			$hat_html = true;
		}
	}
	foreach ( $teile as $t ) {
		if ( ! $t['text'] ) {
			$anhaenge[] = $t;
			continue;
		}
		if ( ++$gelesen > 20 ) {
			$gekuerzt = true; // Mails mit Hunderten Textteilen gibt es nur, um Programme lahmzulegen.
			continue;
		}
		$gekuerzt = $gekuerzt || $t['groesse'] > $grenze;
		$klar     = fdp_utf8( fdp_entpacken( $imap->teil( $uid, $t['nummer'], $grenze ), $t['kodierung'] ), $t['zeichensatz'] );
		if ( $t['typ'] === 'text/html' ) {
			$html .= $klar;
			$text .= $t['alternativ'] ? '' : fdp_html_zu_text( $klar ) . "\n";
		} else {
			$text .= $klar . "\n";
			// Fußzeilen von Mailinglisten hängen als eigener Text an der HTML-Mail.
			$html .= $hat_html && ! $t['alternativ'] ? '<pre style="white-space:pre-wrap">' . fdp_h( $klar ) . '</pre>' : '';
		}
	}
	$text = trim( str_replace( array( "\r\n", "\r" ), "\n", $text ), "\n" );
	if ( trim( $text ) === '' && $html !== '' ) {
		$text = fdp_html_zu_text( $html );
	}
	return compact( 'html', 'text', 'anhaenge', 'gekuerzt' );
}

function fdp_html_zu_text( $html ) {
	// Erst säubern: Danach ist jedes „<“ wirklich ein Element, und strip_tags() verschluckt keinen Text wie „<3“.
	$html = preg_replace( '#<style[^>]*>[^<]*+</style>#', '', fdp_html_saeubern( $html )['html'] );
	$html = preg_replace( '/\s+/u', ' ', $html ) ?? $html;
	// Linkziele mitnehmen, sonst bleibt beim Zitieren nur „hier klicken“ übrig.
	$html = preg_replace_callback( '#<a\b[^>]*?\bhref\s*=\s*(["\'])(https?://[^"\']+)\1[^>]*>(.*?)</a\s*>#is', function ( $m ) {
		$titel = trim( html_entity_decode( wp_strip_all_tags( $m[3] ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
		$ziel  = html_entity_decode( $m[2], ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$nackt = function ( $adresse ) {
			return strtolower( rtrim( preg_replace( '#^https?://(www\.)?#i', '', $adresse ), '/' ) );
		};
		return $titel === '' ? '' : ( $nackt( $titel ) === $nackt( $ziel ) ? $m[3] : $m[3] . ' (' . $m[2] . ')' );
	}, $html ) ?? $html;
	$html = preg_replace( '#<br\s*/?>#i', "\n", $html );
	$html = preg_replace( '#</t[dh]\s*>#i', '  ', $html );
	$html = preg_replace( '#</(p|div|tr|h[1-6]|li|blockquote|table)>#i', "\n", $html );
	$text = html_entity_decode( strip_tags( $html ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	$text = str_replace( "\u{00A0}", ' ', $text );
	return trim( preg_replace( array( '/[ \t]*\n[ \t]*/', '/\n{3,}/' ), array( "\n", "\n\n" ), $text ) );
}

/** Reiner Text als HTML: Links anklickbar, zitierte Zeilen abgesetzt. */
function fdp_text_anzeigen( $text ) {
	$zeilen = array();
	foreach ( explode( "\n", $text ) as $zeile ) {
		$teile = preg_split( '#(https?://[^\s<>"\']+[^\s<>"\'.,;:!?)\]])#iu', $zeile, -1, PREG_SPLIT_DELIM_CAPTURE );
		$klar  = '';
		foreach ( $teile === false ? array( $zeile ) : $teile as $i => $t ) {
			$klar .= $i % 2 ? '<a href="' . fdp_h( $t ) . '" target="_blank" rel="noopener noreferrer">' . fdp_h( $t ) . '</a>' : fdp_h( $t );
		}
		$zeilen[] = preg_match( '/^\s?>/', $zeile ) ? '<span class="fdp-zitat">' . $klar . '</span>' : $klar;
	}
	return implode( "\n", $zeilen );
}

/**
 * Säubert fremdes HTML. Danach kommt es in einen Rahmen ohne Skripte (sandbox) mit eigener
 * Sicherheitsregel (CSP). Bilder aus dem Netz bleiben aus, bis der Knopf gedrückt wird, weil
 * Absender sonst sehen, wann und wo die Mail geöffnet wurde.
 *
 * Die Mail wird nicht gefiltert, sondern neu geschrieben: Nur bekannte Elemente und Angaben kommen
 * durch, jeder Text wird maskiert. PHP und Browser lesen kaputtes HTML nämlich verschieden, und in
 * diesen Unterschieden lässt sich sonst etwas verstecken.
 *
 * @param array $eingebettet Bilder aus der Mail selbst: Kennung => data-Adresse.
 * @return array html, bilder (Anzahl zurückgehaltener Bilder)
 */
function fdp_html_saeubern( $html, array $eingebettet = array(), $bilder_laden = false ) {
	$html = preg_replace( '/<!\[(?:if|endif)\b[^>]*>/i', '', str_replace( "\0", '', (string) $html ) ); // Reste aus Word und Outlook.
	$ohne_stil = (string) preg_replace( '#<style\b[^>]{0,500}>[^<]*+</style#i', '', $html );
	foreach ( preg_split( '/[<>]/', $ohne_stil ) as $stueck ) {
		if ( strlen( $stueck ) > 60000 && preg_match_all( '/[\s\/]/', $stueck ) > 60000 ) {
			// Ein Element mit Zehntausenden Angaben gibt es nur, um Programme lahmzulegen.
			return array( 'html' => '<p>' . fdp_h( strip_tags( $ohne_stil ) ) . '</p>', 'bilder' => 0 ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
	}
	// Der Text ist schon UTF-8. Umlaute als Zahlen schreiben und eine Zeichensatzangabe in der Mail ignorieren, sonst wandelt libxml noch einmal um.
	$ohne_zeichensatz = 1 << 21; // HTML_PARSE_IGNORE_ENC, in PHP ohne eigenen Namen.
	$html   = mb_encode_numericentity( $html, array( 0x80, 0x10FFFF, 0, 0x1FFFFF ), 'UTF-8' );
	$dom    = new DOMDocument();
	$vorher = libxml_use_internal_errors( true );
	$dom->loadHTML( '<html><body>' . $html . '</body></html>', LIBXML_NONET | LIBXML_COMPACT | LIBXML_PARSEHUGE | $ohne_zeichensatz );
	libxml_clear_errors();
	libxml_use_internal_errors( $vorher );
	$lage = array( 'eingebettet' => $eingebettet, 'laden' => $bilder_laden, 'gesperrt' => 0, 'html' => '' );
	if ( $dom->documentElement ) {
		fdp_html_schreiben_knoten( $dom->documentElement, $lage );
	}
	return array( 'html' => $lage['html'], 'bilder' => $lage['gesperrt'] );
}

/** Hängt den Inhalt eines Elements an $lage['html'] an. */
function fdp_html_schreiben_knoten( DOMNode $knoten, array &$lage, $tiefe = 0 ) {
	static $erlaubt = null, $weg = null, $angaben = null;
	if ( $erlaubt === null ) {
		$erlaubt = array_flip( explode( ' ', 'a abbr address article aside b bdi bdo big blockquote br caption center cite code col colgroup dd del details dfn div dl dt em figcaption figure font footer h1 h2 h3 h4 h5 h6 header hr i img ins kbd li main mark nav ol p pre q s samp section small span strike strong style sub summary sup table tbody td tfoot th thead time tr tt u ul var wbr' ) );
		$weg     = array_flip( explode( ' ', 'script iframe frame frameset noframes noembed noscript object embed applet param meta link base title svg math audio video source track template input button select option textarea portal dialog xmp plaintext' ) );
		$angaben = array_flip( explode( ' ', 'style class dir lang title align valign width height bgcolor color border cellpadding cellspacing colspan rowspan face size hspace vspace nowrap start type value alt' ) );
	}
	if ( $tiefe > 5000 ) {
		return; // So tief verschachtelt nur, wer Programme lahmlegen will.
	}
	$neu = &$lage['html'];
	foreach ( $knoten->childNodes as $k ) {
		if ( $k instanceof DOMText ) { // Auch CDATA.
			$neu .= fdp_h( $k->nodeValue );
			continue;
		}
		if ( ! $k instanceof DOMElement ) {
			continue;
		}
		$name = strtolower( $k->nodeName );
		if ( isset( $weg[ $name ] ) ) {
			continue;
		}
		if ( ! isset( $erlaubt[ $name ] ) || ( $tiefe > 400 && $name !== 'style' ) ) {
			fdp_html_schreiben_knoten( $k, $lage, $tiefe + 1 ); // Unbekannt oder viel zu tief: Nur der Inhalt zählt.
			continue;
		}
		if ( $name === 'style' ) {
			// Ohne „<“ kann der Stilblock nicht vorzeitig enden.
			$medium = $k->getAttribute( 'media' ); // Regeln nur fürs Handy oder den Druck sollen nicht überall gelten.
			$neu   .= '<style' . ( $medium !== '' ? ' media="' . fdp_h( $medium ) . '"' : '' ) . '>' . str_replace( '<', '', fdp_css_saeubern( $k->textContent, $lage ) ) . '</style>';
			continue;
		}
		$neu .= '<' . $name;
		foreach ( $k->attributes as $a ) {
			$an   = strtolower( $a->nodeName );
			$wert = $a->nodeValue;
			if ( $an === 'style' ) {
				$wert = fdp_css_saeubern( $wert, $lage );
			}
			if ( isset( $angaben[ $an ] ) && ! ( $name === 'a' && $an === 'title' ) ) {
				$neu .= ' ' . $an . '="' . fdp_h( $wert ) . '"';
			}
		}
		if ( $name === 'a' ) {
			$ziel = trim( preg_replace( '/[\x00-\x20]+/', ' ', $k->getAttribute( 'href' ) ) );
			if ( preg_match( '#^(https?://|mailto:|tel:)#i', $ziel ) ) {
				// Der Titel zeigt beim Darüberfahren, wohin der Link wirklich führt.
				$neu .= ' href="' . fdp_h( $ziel ) . '" title="' . fdp_h( $ziel ) . '" target="_blank" rel="noopener noreferrer"';
			}
		} elseif ( $name === 'img' ) {
			$bild = fdp_bild_adresse( $k->getAttribute( 'src' ), $lage );
			$neu .= $bild !== '' ? ' src="' . fdp_h( $bild ) . '"' : '';
		}
		$neu .= '>';
		if ( ! in_array( $name, array( 'br', 'hr', 'img', 'col', 'wbr' ), true ) ) {
			fdp_html_schreiben_knoten( $k, $lage, $tiefe + 1 );
			$neu .= '</' . $name . '>';
		}
	}
}

/** Erlaubte Bildadresse oder leer. Zurückgehaltene Bilder werden gezählt. */
function fdp_bild_adresse( $adresse, array &$lage ) {
	$adresse = trim( preg_replace( '/[\x00-\x20]+/', ' ', $adresse ) );
	if ( stripos( $adresse, 'cid:' ) === 0 ) {
		return $lage['eingebettet'][ rawurldecode( substr( $adresse, 4 ) ) ] ?? '';
	}
	if ( preg_match( '#^data:image/(png|jpe?g|gif|webp);base64,#i', $adresse ) ) {
		return $adresse;
	}
	if ( ! preg_match( '#^(https?:)?//#i', $adresse ) ) {
		return '';
	}
	if ( $lage['laden'] ) {
		return preg_replace( '#^(https?:)?//#i', 'https://', $adresse );
	}
	++$lage['gesperrt'];
	return '';
}

/** Nimmt Netzadressen aus Stilangaben. Die Regel des Rahmens würde sie ohnehin nicht laden, doppelt hält besser. */
function fdp_css_saeubern( $css, array &$lage ) {
	$css = preg_replace( '/@import[^;]*;?/i', '', (string) $css );
	if ( $lage['laden'] ) {
		return (string) $css;
	}
	return (string) preg_replace_callback( '/url\(\s*(["\']?)(?!\s*["\']?data:image\/)[^)]*\)?/i', function () use ( &$lage ) {
		++$lage['gesperrt'];
		return 'none';
	}, (string) $css );
}

/** Ganze Seite für den Rahmen. */
function fdp_rahmen_seite( $html, $bilder_laden ) {
	$regel = "default-src 'none'; style-src 'unsafe-inline'; img-src data:" . ( $bilder_laden ? ' https:' : '' ) . "; form-action 'none'; base-uri 'none'";
	return '<!doctype html><html lang="de"><head><meta charset="utf-8">'
		. '<meta http-equiv="Content-Security-Policy" content="' . $regel . '">'
		. '<meta name="referrer" content="no-referrer"><meta http-equiv="x-dns-prefetch-control" content="off"><meta name="viewport" content="width=device-width,initial-scale=1">'
		. '<style>html{overflow-x:auto}body{margin:0;padding:2px;font:15px/1.55 -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;color:#1d2327;background:#fff;overflow-wrap:anywhere}img{max-width:100%;height:auto}blockquote{margin:0 0 0 .5em;padding-left:.8em;border-left:2px solid #c3c4c7}pre{white-space:pre-wrap}</style>'
		. '</head><body>' . $html . '</body></html>';
}
