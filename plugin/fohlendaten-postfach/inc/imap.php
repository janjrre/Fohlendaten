<?php
defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Fehlertexte werden erst bei der Ausgabe maskiert, in fdp_seite_ausgeben().
// phpcs:disable WordPress.WP.AlternativeFunctions -- Hier geht es um Netzverbindungen, nicht um Dateien.

/** Fehler mit einem Text, der so angezeigt werden darf. „art“: verbindung, anmeldung, befehl, unklar. */
class FDP_Fehler extends Exception {
	public $art;
	public $antwort; // Was der Mailserver wörtlich gesagt hat, nur zur Auswertung.
	public function __construct( $text, $art = 'befehl', $antwort = '' ) {
		parent::__construct( $text );
		$this->art     = $art;
		$this->antwort = $antwort;
	}
}

/** Text, der als Block mit Längenangabe übertragen wird (für Umlaute, Zeilenumbrüche, ganze Mails). */
class FDP_Block {
	public $text;
	public function __construct( #[\SensitiveParameter] $text ) {
		$this->text = (string) $text;
	}
}

/**
 * Kleiner IMAP-Client (RFC 3501). PHP bringt keine IMAP-Erweiterung mehr mit, deshalb spricht
 * das Plugin selbst mit dem Server. Es nutzt nur, was die Oberfläche braucht.
 */
class FDP_Imap {
	const MAX_BLOCK = 83886080; // 80 MB

	private $draht;
	private $nummer = 0;
	private $kann   = null;
	public $gueltigkeit = 0; // UIDVALIDITY des geöffneten Ordners
	public $anzahl      = 0;

	public static function verbinden( $host, $port, $art, $frist = 10 ) {
		$kontext = stream_context_create( array( 'ssl' => array(
			'verify_peer'      => true,
			'verify_peer_name' => true,
			'peer_name'        => $host,
			'SNI_enabled'      => true,
		) ) );
		$draht = @stream_socket_client( ( $art === 'ssl' ? 'ssl://' : 'tcp://' ) . $host . ':' . (int) $port, $nr, $text, $frist, STREAM_CLIENT_CONNECT, $kontext ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		if ( ! $draht ) {
			throw new FDP_Fehler( sprintf( 'Keine Verbindung zu %s über Port %d.', $host, $port ), 'verbindung' );
		}
		stream_set_timeout( $draht, 30 );
		$ich        = new self();
		$ich->draht = $draht;
		$gruss      = $ich->antwort_lesen();
		if ( ! preg_match( '/^\* OK\b/i', $gruss ) ) {
			throw new FDP_Fehler( sprintf( '%s nimmt gerade keine Verbindung an.', $host ), 'verbindung' );
		}
		if ( $art === 'starttls' ) {
			$ich->befehl( 'STARTTLS' );
			// Was jetzt schon im Puffer liegt, kam unverschlüsselt und könnte untergeschoben sein.
			$stand = stream_get_meta_data( $draht );
			if ( ! empty( $stand['unread_bytes'] ) || ! @stream_socket_enable_crypto( $draht, true, STREAM_CRYPTO_METHOD_TLS_CLIENT ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
				throw new FDP_Fehler( sprintf( 'Mit %s kam keine verschlüsselte Verbindung zustande.', $host ), 'verbindung' );
			}
		}
		return $ich;
	}

	public function anmelden( $name, #[\SensitiveParameter] $passwort ) {
		try {
			$this->befehl( 'LOGIN', array( self::text( $name ), self::text( $passwort ) ) );
		} catch ( FDP_Fehler $e ) {
			if ( $e->art === 'befehl' ) {
				if ( preg_match( '/\[(UNAVAILABLE|INUSE|LIMIT|SERVERBUG|CONTACTADMIN)\]/i', $e->antwort ) ) {
					throw new FDP_Fehler( 'Der Mailserver ist gerade gestört. Bitte versuch es in ein paar Minuten noch einmal.', 'verbindung' );
				}
				throw new FDP_Fehler( 'Der Mailserver nimmt Adresse oder Passwort nicht an.', 'anmeldung' );
			}
			throw $e;
		}
		$this->kann = null; // Nach der Anmeldung kann der Server oft mehr.
	}

	public function schliessen() {
		if ( is_resource( $this->draht ) ) {
			@fwrite( $this->draht, 'F' . ( ++$this->nummer ) . " LOGOUT\r\n" ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
			fclose( $this->draht );
		}
		$this->draht = null;
	}

	public function kann( $faehigkeit ) {
		if ( $this->kann === null ) {
			$this->kann = array();
			foreach ( $this->befehl( 'CAPABILITY' ) as $antwort ) {
				if ( preg_match( '/^\* CAPABILITY (.+)$/i', trim( $antwort ), $m ) ) {
					$this->kann = array_map( 'strtoupper', preg_split( '/\s+/', $m[1] ) );
				}
			}
		}
		return in_array( strtoupper( $faehigkeit ), $this->kann, true );
	}

	/* --- Ordner ------------------------------------------------------- */

	/** Alle Ordner: Liste aus name (wie auf dem Server), titel, trenner, merkmale. */
	public function ordner() {
		$zusatz = $this->kann( 'SPECIAL-USE' ) && $this->kann( 'LIST-EXTENDED' ) ? array( 'RETURN (SPECIAL-USE)' ) : array();
		$liste  = array();
		foreach ( $this->befehl( 'LIST', array_merge( array( '""', '"*"' ), $zusatz ) ) as $antwort ) {
			$w = self::zerlegen( $antwort );
			if ( strtoupper( (string) ( $w[0] ?? '' ) ) !== 'LIST' || ! isset( $w[3] ) ) {
				continue;
			}
			$merkmale = array_map( 'strtolower', array_filter( (array) $w[1], 'is_string' ) );
			if ( in_array( '\noselect', $merkmale, true ) || in_array( '\nonexistent', $merkmale, true ) ) {
				continue;
			}
			$name    = strtoupper( $w[3] ) === 'INBOX' ? 'INBOX' : (string) $w[3];
			$liste[] = array(
				'name'     => $name,
				'titel'    => self::aus_utf7( $name ),
				'trenner'  => (string) $w[2],
				'merkmale' => $merkmale,
			);
		}
		return $liste;
	}

	public function ungelesen( $ordner ) {
		foreach ( $this->befehl( 'STATUS', array( self::text( $ordner ), '(UNSEEN)' ) ) as $antwort ) {
			if ( preg_match( '/\(UNSEEN (\d+)\)\s*$/i', $antwort, $m ) ) {
				return (int) $m[1];
			}
		}
		return 0;
	}

	public function oeffnen( $ordner, $aendern = false ) {
		$this->gueltigkeit = 0;
		$this->anzahl      = 0;
		foreach ( $this->befehl( $aendern ? 'SELECT' : 'EXAMINE', array( self::text( $ordner ) ) ) as $antwort ) {
			if ( preg_match( '/^\* OK \[UIDVALIDITY (\d+)\]/i', $antwort, $m ) ) {
				$this->gueltigkeit = (int) $m[1];
			} elseif ( preg_match( '/^\* (\d+) EXISTS/i', $antwort, $m ) ) {
				$this->anzahl = (int) $m[1];
			}
		}
	}

	/* --- Mails -------------------------------------------------------- */

	/** UIDs, neueste zuerst. */
	public function suchen( $begriff = '' ) {
		if ( $this->anzahl === 0 ) {
			return array();
		}
		$frage = $begriff === '' ? array( 'ALL' ) : array( 'TEXT', self::text( $begriff ) );
		$sortiert = $this->kann( 'SORT' );
		if ( $sortiert ) {
			$antworten = $this->befehl( 'UID SORT', array_merge( array( '(REVERSE ARRIVAL)', 'UTF-8' ), $frage ) );
		} else {
			$antworten = $this->befehl( 'UID SEARCH', $begriff === '' ? $frage : array_merge( array( 'CHARSET UTF-8' ), $frage ) );
		}
		$uids = array();
		foreach ( $antworten as $antwort ) {
			if ( preg_match( '/^\* (?:SORT|SEARCH) (?=\d)/i', $antwort, $m ) ) {
				$uids = array_merge( $uids, array_filter( array_map( 'intval', explode( ' ', trim( substr( $antwort, strlen( $m[0] ) ) ) ) ) ) );
			}
		}
		if ( ! $sortiert ) {
			rsort( $uids );
			if ( count( $uids ) <= 3000 ) {
				// Verschobene Mails haben hohe Nummern. Nach Eingang sortieren, solange das schnell geht.
				$zeiten = array_map( function ( $mail ) {
					return (int) strtotime( (string) ( $mail['INTERNALDATE'] ?? '' ) );
				}, $this->holen( $uids, 'INTERNALDATE' ) );
				usort( $uids, function ( $a, $b ) use ( $zeiten ) {
					return array( $zeiten[ $b ] ?? 0, $b ) <=> array( $zeiten[ $a ] ?? 0, $a );
				} );
			}
		}
		return $uids;
	}

	/** Holt Angaben zu Mails: UID => array( 'FLAGS' => …, 'ENVELOPE' => …, … ). */
	public function holen( array $uids, $was ) {
		$ergebnis = array();
		$uids     = array_filter( array_map( 'intval', $uids ) );
		if ( ! $uids ) {
			return $ergebnis;
		}
		foreach ( $this->befehl( 'UID FETCH', array( implode( ',', $uids ), '(UID ' . $was . ')' ) ) as $antwort ) {
			if ( ! preg_match( '/^\* \d+ FETCH /i', $antwort ) ) {
				continue;
			}
			$paare = self::zerlegen( $antwort )[2] ?? array();
			$mail  = array();
			for ( $i = 0; $i + 1 < count( $paare ); $i += 2 ) {
				$feld = strtoupper( (string) $paare[ $i ] );
				$mail[ strpos( $feld, 'BODY[' ) === 0 ? 'TEIL' : $feld ] = $paare[ $i + 1 ];
			}
			if ( isset( $mail['UID'] ) ) {
				$uid              = (int) $mail['UID'];
				$ergebnis[ $uid ] = array_merge( $ergebnis[ $uid ] ?? array(), $mail );
			}
		}
		return $ergebnis;
	}

	/** Ein Stück einer Mail, zum Beispiel „1.2“ oder „HEADER“, noch kodiert. */
	public function teil( $uid, $nummer, $hoechstens = 0 ) {
		if ( ! preg_match( '/^(\d+(\.\d+)*|HEADER(\.FIELDS \([A-Z -]+\))?)$/', $nummer ) ) {
			throw new FDP_Fehler( 'Diesen Teil der Mail gibt es nicht.' );
		}
		$mail = $this->holen( array( $uid ), 'BODY.PEEK[' . $nummer . ']' . ( $hoechstens ? '<0.' . (int) $hoechstens . '>' : '' ) );
		return (string) ( $mail[ (int) $uid ]['TEIL'] ?? '' );
	}

	public function markieren( array $uids, $marke, $setzen = true ) {
		$uids = array_filter( array_map( 'intval', $uids ) );
		if ( $uids && in_array( $marke, array( '\Seen', '\Answered', '\Deleted', '$Forwarded' ), true ) ) {
			$this->befehl( 'UID STORE', array( implode( ',', $uids ), ( $setzen ? '+' : '-' ) . 'FLAGS.SILENT', '(' . $marke . ')' ) );
		}
	}

	public function verschieben( array $uids, $ziel ) {
		$menge = implode( ',', array_filter( array_map( 'intval', $uids ) ) );
		if ( $menge === '' ) {
			return;
		}
		if ( $this->kann( 'MOVE' ) ) {
			$this->befehl( 'UID MOVE', array( $menge, self::text( $ziel ) ) );
			return;
		}
		$this->befehl( 'UID COPY', array( $menge, self::text( $ziel ) ) );
		$this->loeschen( $uids );
	}

	/** Endgültig löschen. */
	public function loeschen( array $uids ) {
		$menge = implode( ',', array_filter( array_map( 'intval', $uids ) ) );
		if ( $menge === '' ) {
			return;
		}
		$this->markieren( $uids, '\Deleted' );
		// Mit UIDPLUS verschwinden nur diese Mails, sonst alle, die schon zum Löschen vorgemerkt sind.
		$this->kann( 'UIDPLUS' ) ? $this->befehl( 'UID EXPUNGE', array( $menge ) ) : $this->befehl( 'EXPUNGE' );
	}

	public function ablegen( $ordner, $mail, $marken = '\Seen' ) {
		$this->befehl( 'APPEND', array( self::text( $ordner ), '(' . $marken . ')', new FDP_Block( $mail ) ) );
	}

	/* --- Leitung ------------------------------------------------------ */

	/** Schickt einen Befehl und gibt die Antwortzeilen ohne die Schlusszeile zurück. */
	private function befehl( $befehl, #[\SensitiveParameter] array $angaben = array() ) {
		$marke  = 'F' . ( ++$this->nummer );
		$puffer = $marke . ' ' . $befehl;
		$zeilen = array();
		foreach ( $angaben as $a ) {
			if ( ! $a instanceof FDP_Block ) {
				$puffer .= ' ' . $a;
				continue;
			}
			$this->senden( $puffer . ' {' . strlen( $a->text ) . "}\r\n" );
			do {
				$antwort = $this->antwort_lesen();
				$this->status_pruefen( $marke, $antwort );
				if ( $antwort[0] === '*' ) {
					$zeilen[] = $antwort;
				}
			} while ( $antwort[0] !== '+' );
			$puffer = $a->text;
		}
		$this->senden( $puffer . "\r\n" );
		while ( true ) {
			$antwort = $this->antwort_lesen();
			if ( $this->status_pruefen( $marke, $antwort ) ) {
				return $zeilen;
			}
			$zeilen[] = $antwort;
		}
	}

	private function status_pruefen( $marke, $antwort ) {
		if ( strpos( $antwort, $marke . ' ' ) !== 0 ) {
			return false;
		}
		if ( preg_match( '/^\S+ OK\b/i', $antwort ) ) {
			return true;
		}
		$grund = trim( preg_replace( '/^\S+ (NO|BAD)\s*(\[[^\]]*\])?/i', '', $antwort ) );
		throw new FDP_Fehler( 'Der Mailserver hat abgelehnt: ' . mb_substr( fdp_utf8( $grund ), 0, 200 ), 'befehl', $antwort );
	}

	private function senden( #[\SensitiveParameter] $daten ) {
		$laenge = strlen( $daten );
		for ( $weg = 0; $weg < $laenge; $weg += $n ) {
			$n = @fwrite( $this->draht, $weg ? substr( $daten, $weg, 1048576 ) : ( $laenge > 1048576 ? substr( $daten, 0, 1048576 ) : $daten ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
			if ( ! $n ) {
				throw new FDP_Fehler( 'Die Verbindung zum Mailserver ist abgebrochen.', 'verbindung' );
			}
		}
	}

	/** Eine vollständige Antwort, eingebettete Blöcke bleiben darin stehen. */
	private function antwort_lesen() {
		$antwort = '';
		do {
			$zeile = '';
			do {
				$stueck = fgets( $this->draht, 65536 );
				if ( $stueck === false ) {
					throw new FDP_Fehler( 'Der Mailserver antwortet nicht mehr.', 'verbindung' );
				}
				$zeile .= $stueck;
			} while ( substr( $stueck, -1 ) !== "\n" );
			$antwort .= $zeile;
			$block    = preg_match( '/\{(\d+)\}\r?\n$/', $zeile, $m ) ? (int) $m[1] : -1;
			if ( $block > self::MAX_BLOCK ) {
				throw new FDP_Fehler( 'Diese Mail ist zu groß, um sie hier zu öffnen.' );
			}
			for ( $rest = $block; $rest > 0; $rest -= strlen( $stueck ) ) {
				$stueck = fread( $this->draht, min( $rest, 262144 ) );
				if ( $stueck === false || $stueck === '' ) {
					throw new FDP_Fehler( 'Der Mailserver antwortet nicht mehr.', 'verbindung' );
				}
				$antwort .= $stueck;
			}
		} while ( $block >= 0 );
		return $antwort;
	}

	/* --- Schreibweise ------------------------------------------------- */

	public static function text( #[\SensitiveParameter] $text ) {
		$text = str_replace( "\0", '', (string) $text );
		if ( preg_match( '/[^\x20-\x7E]/', $text ) ) {
			return new FDP_Block( $text );
		}
		return '"' . addcslashes( $text, '"\\' ) . '"';
	}

	/** Ordnernamen stehen auf dem Server in einer eigenen Schreibweise („Entw&APw-rfe“). */
	public static function aus_utf7( $name ) {
		$klar = preg_match( '/&[A-Za-z0-9+,]*-/', $name ) ? mb_convert_encoding( $name, 'UTF-8', 'UTF7-IMAP' ) : $name;
		return fdp_utf8( $klar );
	}

	/** Zerlegt „* 1 FETCH (…)“ in verschachtelte Listen. NIL wird zu null. */
	public static function zerlegen( $antwort ) {
		$ort = strncmp( $antwort, '* ', 2 ) === 0 ? 2 : 0;
		return self::liste( $antwort, $ort, 0 );
	}

	private static function liste( $s, &$ort, $tiefe ) {
		$werte = array();
		$ende  = strlen( $s );
		while ( $ort < $ende ) {
			$z = $s[ $ort ];
			if ( $z === '(' ) {
				++$ort;
				$innen   = self::liste( $s, $ort, $tiefe + 1 );
				$werte[] = $tiefe < 150 ? $innen : array(); // Absichtlich zu tief verschachtelte Mails: Rest weglassen.
			} elseif ( $z === ')' ) {
				++$ort;
				return $werte;
			} elseif ( $z === '"' ) {
				$start = ++$ort;
				while ( $ort < $ende && $s[ $ort ] !== '"' ) {
					$ort += $s[ $ort ] === '\\' ? 2 : 1;
				}
				$werte[] = preg_replace( '/\\\\(.)/s', '$1', substr( $s, $start, max( 0, $ort - $start ) ) );
				++$ort;
			} elseif ( $z === '{' && preg_match( '/\G\{(\d+)\}\r?\n/', $s, $m, 0, $ort ) ) {
				$ort    += strlen( $m[0] );
				$werte[] = substr( $s, $ort, (int) $m[1] );
				$ort    += (int) $m[1];
			} elseif ( $z === ' ' || $z === "\r" || $z === "\n" ) {
				++$ort;
			} else {
				// Wort, auch mit Klammerzusatz wie BODY[HEADER.FIELDS (REFERENCES)]<0>.
				preg_match( '/\G(?:[^\s()\[\]"]*\[[^\]]*\](?:<\d+>)?|[^\s()"]+|.)/s', $s, $m, 0, $ort );
				$ort    += strlen( $m[0] );
				$werte[] = strtoupper( $m[0] ) === 'NIL' ? null : $m[0];
			}
		}
		return $werte;
	}
}

/** Macht aus Bytes unbekannter Herkunft gültiges UTF-8. */
function fdp_utf8( $text, $zeichensatz = '' ) {
	$text = (string) $text;
	$satz = strtolower( trim( (string) $zeichensatz, " \t\"'" ) );
	if ( $satz === '' || in_array( $satz, array( 'utf-8', 'utf8', 'us-ascii', 'ascii', 'unknown-8bit' ), true ) ) {
		// Ausdrücklich UTF-8, aber zum Beispiel mitten im Umlaut abgeschnitten: nur das kaputte Zeichen ersetzen.
		if ( strpos( $satz, 'utf' ) === 0 || mb_check_encoding( $text, 'UTF-8' ) ) {
			return mb_scrub( $text, 'UTF-8' );
		}
		$satz = 'windows-1252';
	}
	// Viele Programme schreiben „iso-8859-1“ und meinen Windows-1252 (Anführungszeichen, Euro).
	$satz = in_array( $satz, array( 'iso-8859-1', 'latin1', 'iso8859-1' ), true ) ? 'windows-1252' : $satz;
	$neu  = false;
	if ( preg_match( '/^[a-z0-9_.:-]{1,40}$/', $satz ) ) {
		$neu = @iconv( $satz, 'UTF-8//IGNORE', $text ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	}
	if ( $neu === false || ( $neu === '' && $text !== '' ) ) {
		$neu = mb_convert_encoding( $text, 'UTF-8', mb_check_encoding( $text, 'UTF-8' ) ? 'UTF-8' : 'Windows-1252' );
	}
	return mb_scrub( $neu, 'UTF-8' );
}
