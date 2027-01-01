<?php
/**
 * Seite „Das Sammelalbum“ (/sammelalbum/): jeder Gladbacher hat seinen Platz, nach Jahrzehnten und in der Reihenfolge, in der sie kamen. Wo es ein freies Foto gibt, klebt ein Bild, sonst steht dort die Nummer.
 * Die Bilder im Hochformat liegen im Plugin „Fohlendaten Fotos“: bilder/<Kürzel des Spielers>-k.webp, im Eintrag des Fotos unter „k“ mit einer Prüfziffer.
 */
defined( 'ABSPATH' ) || exit;

/** Wer oben auf dem Stapel liegt, von hinten nach vorn. Alle im Trikot von Gladbach. */
const DCT_SAMMEL_STAPEL = array( 'uwe-rahn', 'max-kruse', 'juan-arango', 'ramy-bensebaini', 'jupp-heynckes' );

/** Klebebilder: Kürzel des Spielers => array( Kürzel des Fotos, Adresse ). */
function dct_sammel_bilder() {
	static $aus = null;
	if ( null === $aus ) {
		$aus = array();
		foreach ( dct_lager() as $id => $f ) {
			foreach ( $f['k'] ?? array() as $wer => $v ) {
				$aus[ $wer ] = array( $id, substr( $f['url'], 0, -strlen( $id ) ) . $wer . '-k.webp?v=' . $v );
			}
		}
	}
	return $aus;
}

/** Alle Plätze: Kürzel => array( nr, e, foto ). Die Nummer folgt dem Jahr, in dem einer kam. */
function dct_sammel_plaetze() {
	$da  = dct_sammel_bilder();
	$aus = array();
	$nr  = 0;
	foreach ( dct_gladbacher() as $id => $e ) {
		$aus[ $id ] = array(
			'nr'   => ++$nr,
			'e'    => $e,
			'foto' => $da[ $id ][0] ?? '',
		);
	}
	return $aus;
}

/** Die Seiten des Albums: Jahrzehnt => Plätze, die neuesten vorn. Die vor 1960 teilen sich eine. */
function dct_sammel_seiten() {
	$aus = array();
	foreach ( dct_sammel_plaetze() as $id => $p ) {
		$aus[ intdiv( max( 1955, $p['e']['z'][0][0] ?? 1955 ), 10 ) * 10 ][ $id ] = $p;
	}
	krsort( $aus );
	return $aus;
}

/** „1970er“ oder „Vor 1960“. */
function dct_sammel_name( $jahr ) {
	return 1950 === $jahr ? 'Vor 1960' : $jahr . 'er';
}

/** Wie viele von diesen Plätzen haben ein Bild? */
function dct_sammel_da( $plaetze ) {
	return count( array_filter( array_column( $plaetze, 'foto' ) ) );
}

/** Ein Klebebild. Der Name steht immer daneben, deshalb bleibt die Beschreibung leer. */
function dct_sammel_bild( $id, $eilig = false ) {
	$b = dct_sammel_bilder()[ $id ] ?? null;
	return $b ? '<img src="' . esc_url( $b[1] ) . '" width="330" height="440" alt="" loading="' . ( $eilig ? 'eager' : 'lazy' ) . '" decoding="async">' : '';
}

/** Ein Platz im Album: geklebtes Bild oder leeres Feld mit Nummer, darunter Name und Jahre. */
function dct_sammel_platz( $id, $p ) {
	$zeit = dct_gladbacher_zeit( $p['e'] );
	$foto = $p['foto'] ? dct_lager()[ $p['foto'] ] : array();
	$jahr = $foto['jahr'] ?? 0;
	$von  = $p['e']['z'][0][0] ?? 0;
	$bis  = $p['e']['z'] ? end( $p['e']['z'] )[1] ?? 9999 : 0;
	$html = '<li' . ( $p['foto'] ? ' class="ist-da"' : '' ) . '><a href="' . esc_url( dct_gladbacher_url( $id ) ) . '">'
		. ( $p['foto'] ? dct_sammel_bild( $id ) : '<i data-nr="' . (int) $p['nr'] . '" aria-hidden="true"></i>' )
		. '<b>' . esc_html( $p['e']['n'] ) . '</b></a><small>' . esc_html( $zeit );
	// Wer erst Jahre später oder früher fotografiert wurde, trägt oft ein anderes Trikot. Dann steht dabei, von wann das Bild ist. Im Jahr eines Wechsels sagt „hemd“, für wen er da spielte.
	$dazu = '';
	if ( $foto && ! $jahr ) {
		$dazu = $foto['wir'] ? '' : 'Bild von später';
	} elseif ( $foto && ( $jahr < $von || $jahr > $bis ) ) {
		$dazu = 'Bild von ' . (int) $jahr;
	} elseif ( $foto && $foto['hemd'] ) {
		$dazu = 'Hier für ' . $foto['hemd'];
	}
	return $html . ( $dazu ? ( $zeit ? ' ' : '' ) . '<span>' . esc_html( $dazu ) . '</span>' : '' ) . '</small></li>';
}

/** Eine Albumseite in klein: je Platz ein Kästchen, die beklebten hell. */
function dct_sammel_klein( $plaetze, $spalten ) {
	$pfad = array( '', '' );
	$i    = 0;
	foreach ( $plaetze as $p ) {
		$pfad[ $p['foto'] ? 1 : 0 ] .= 'M' . ( 8 * ( $i % $spalten ) ) . ' ' . ( 10 * intdiv( $i, $spalten ) ) . 'h6v8h-6z';
		++$i;
	}
	return '<svg viewBox="0 0 ' . ( 8 * $spalten - 2 ) . ' ' . ( 10 * (int) ceil( $i / $spalten ) - 2 ) . '" aria-hidden="true" focusable="false"><path class="ist-leer" d="' . $pfad[0] . '"/><path class="ist-da" d="' . $pfad[1] . '"/></svg>';
}

/** Das Bild für Kacheln: alle Plätze auf einen Blick. */
function dct_sammel_silhouette() {
	$p = dct_sammel_plaetze();
	return dct_sammel_da( $p ) ? str_replace( '<svg ', '<svg class="silhouette sammel__mini" ', dct_sammel_klein( $p, 34 ) ) : '';
}

/** Woher die Fotos einer Seite sind: Name, Jahr, Urheber, Lizenz und Quelle. */
function dct_sammel_nachweise( $plaetze ) {
	$html = '';
	foreach ( $plaetze as $p ) {
		if ( $p['foto'] ) {
			$f     = dct_lager()[ $p['foto'] ];
			$html .= '<li><b>' . esc_html( $p['e']['n'] ) . '</b>' . ( $f['jahr'] ? ', ' . (int) $f['jahr'] : '' ) . '. ' . dct_lager_nachweis( array( 'x' => false ) + $f ) . '</li>';
		}
	}
	return $html;
}

/** Die Adresse der Seite mit der Bitte um Fotos, leer, solange es sie nicht gibt. */
function dct_sammel_bitte() {
	$url = dct_seite_url( 'sammelalbum' );
	return $url ? $url . '#mitmachen' : '';
}

/** An welche Adresse die Fotos gehen: dieselbe wie im Impressum. */
function dct_sammel_adresse() {
	return 'kontakt@' . preg_replace( '/^www\./', '', (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
}

/** Link, der eine fast fertige Mail öffnet. Die Erlaubnis steht schon darin. */
function dct_sammel_mail() {
	$text = "Hallo,\r\n\r\nim Anhang ist ein Foto fürs Sammelalbum.\r\n\r\nWer ist zu sehen:\r\nWann und wo:\r\nDieser Name soll am Bild stehen:\r\n\r\nIch habe das Foto selbst gemacht. Ihr dürft es auf " . preg_replace( '/^kontakt@/', '', dct_sammel_adresse() ) . " zeigen und dafür zuschneiden, auch wenn dort später einmal Werbung steht. Das gilt, bis ich es widerrufe.\r\n\r\nViele Grüße\r\n";
	return 'mailto:' . dct_sammel_adresse() . '?subject=' . rawurlencode( 'Foto fürs Sammelalbum' ) . '&body=' . rawurlencode( $text );
}
