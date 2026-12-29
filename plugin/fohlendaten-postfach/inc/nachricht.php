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
	return mb_substr( trim( (string) $name, " .\t" ), 0, 150 );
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
	$html = preg_replace( '#<(style|script|head|title)\b[^>]*>.*?</\1\s*>#is', '', $html ) ?? $html;
	$html = preg_replace( '/\s+/u', ' ', $html ) ?? $html;
	$html = preg_replace( '#<br\s*/?>#i', "\n", $html );
	$html = preg_replace( '#</(p|div|tr|h[1-6]|li|blockquote|table)>#i', "\n", $html );
	$text = html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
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
 * @param array $eingebettet Bilder aus der Mail selbst: Kennung => data-Adresse.
 * @return array html, bilder (Anzahl zurückgehaltener Bilder)
 */
function fdp_html_saeubern( $html, array $eingebettet = array(), $bilder_laden = false ) {
	$html   = preg_replace( '/<\?xml[^>]*>|\x00/i', '', (string) $html );
	$dom    = new DOMDocument();
	$vorher = libxml_use_internal_errors( true );
	$dom->loadHTML( '<?xml encoding="UTF-8"><html><body>' . $html . '</body></html>', LIBXML_NONET | LIBXML_COMPACT );
	libxml_clear_errors();
	libxml_use_internal_errors( $vorher );

	$weg     = array( 'script', 'iframe', 'frame', 'frameset', 'object', 'embed', 'applet', 'meta', 'link', 'base', 'svg', 'math', 'audio', 'video', 'source', 'track', 'template', 'noscript', 'input', 'button', 'select', 'textarea', 'title', 'portal', 'dialog' );
	$gesperrt = 0;
	$knoten  = array();
	foreach ( ( new DOMXPath( $dom ) )->query( '//*|//comment()|//processing-instruction()' ) as $k ) {
		$knoten[] = $k;
	}
	foreach ( $knoten as $k ) {
		if ( ! $k instanceof DOMElement || in_array( strtolower( $k->nodeName ), $weg, true ) || strpos( $k->nodeName, ':' ) !== false ) {
			if ( $k->parentNode && $k->parentNode !== $dom ) {
				$k->parentNode->removeChild( $k );
			}
			continue;
		}
		$name = strtolower( $k->nodeName );
		if ( $name === 'form' ) {
			// Formulare auflösen, ihr Text bleibt stehen.
			while ( $k->firstChild ) {
				$k->parentNode->insertBefore( $k->firstChild, $k );
			}
			$k->parentNode->removeChild( $k );
			continue;
		}
		if ( ! $bilder_laden && $name === 'style' ) {
			$k->textContent = fdp_css_ohne_netz( $k->textContent, $gesperrt );
		}
		foreach ( iterator_to_array( $k->attributes ) as $a ) {
			$an   = strtolower( $a->nodeName );
			$wert = trim( preg_replace( '/[\x00-\x20]+/', ' ', $a->nodeValue ) );
			if ( strpos( $an, 'on' ) === 0 || in_array( $an, array( 'srcset', 'srcdoc', 'action', 'formaction', 'ping', 'background', 'poster', 'data', 'target', 'rel', 'usemap', 'autofocus', 'contenteditable', 'xmlns' ), true ) || strpos( $an, ':' ) !== false ) {
				$k->removeAttribute( $a->nodeName );
			} elseif ( $an === 'style' ) {
				if ( ! $bilder_laden ) {
					$k->setAttribute( 'style', fdp_css_ohne_netz( $a->nodeValue, $gesperrt ) );
				}
			} elseif ( $an === 'href' ) {
				if ( ! in_array( $name, array( 'a', 'area' ), true ) || ! preg_match( '#^(https?://|mailto:|tel:)#i', $wert ) ) {
					$k->removeAttribute( $a->nodeName );
				}
			} elseif ( $an === 'src' ) {
				$k->removeAttribute( $a->nodeName );
				if ( $name !== 'img' ) {
					continue;
				}
				if ( stripos( $wert, 'cid:' ) === 0 ) {
					$kennung = rawurldecode( substr( $wert, 4 ) );
					if ( isset( $eingebettet[ $kennung ] ) ) {
						$k->setAttribute( 'src', $eingebettet[ $kennung ] );
					}
				} elseif ( preg_match( '#^data:image/(png|jpe?g|gif|webp);base64,[A-Za-z0-9+/= ]+$#i', $wert ) ) {
					$k->setAttribute( 'src', $wert );
				} elseif ( preg_match( '#^(https?:)?//#i', $wert ) ) {
					if ( $bilder_laden ) {
						$k->setAttribute( 'src', preg_replace( '#^(https?:)?//#i', 'https://', $wert ) );
					} else {
						++$gesperrt;
					}
				}
			}
		}
		if ( $name === 'a' && $k->hasAttribute( 'href' ) ) {
			$k->setAttribute( 'target', '_blank' );
			$k->setAttribute( 'rel', 'noopener noreferrer' );
			// Beim Darüberfahren zeigen, wohin der Link wirklich führt.
			$k->setAttribute( 'title', $k->getAttribute( 'href' ) );
		}
	}
	$body   = $dom->getElementsByTagName( 'body' )->item( 0 );
	$sauber = '';
	foreach ( $body ? iterator_to_array( $body->childNodes ) : array() as $k ) {
		$sauber .= $dom->saveHTML( $k );
	}
	return array( 'html' => $sauber, 'bilder' => $gesperrt );
}

/** Nimmt Adressen aus Stilangaben. Die Regel des Rahmens würde sie ohnehin nicht laden, doppelt hält besser. */
function fdp_css_ohne_netz( $css, &$gesperrt ) {
	$css = preg_replace( '/@import[^;]*;?/i', '', (string) $css );
	return (string) preg_replace_callback( '/url\(\s*(["\']?)(?!\s*["\']?data:image\/)[^)]*\)?/i', function () use ( &$gesperrt ) {
		++$gesperrt;
		return 'none';
	}, $css );
}

/** Ganze Seite für den Rahmen. */
function fdp_rahmen_seite( $html, $bilder_laden ) {
	$regel = "default-src 'none'; style-src 'unsafe-inline'; img-src data:" . ( $bilder_laden ? ' https:' : '' ) . "; form-action 'none'; base-uri 'none'";
	return '<!doctype html><html lang="de"><head><meta charset="utf-8">'
		. '<meta http-equiv="Content-Security-Policy" content="' . $regel . '">'
		. '<meta name="referrer" content="no-referrer"><meta name="viewport" content="width=device-width,initial-scale=1">'
		. '<style>html{overflow-x:auto}body{margin:0;padding:2px;font:15px/1.55 -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;color:#1d2327;background:#fff;overflow-wrap:anywhere}img{max-width:100%;height:auto}blockquote{margin:0 0 0 .5em;padding-left:.8em;border-left:2px solid #c3c4c7}pre{white-space:pre-wrap}</style>'
		. '</head><body>' . $html . '</body></html>';
}
