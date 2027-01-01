<?php
/**
 * Namen in den Beiträgen: Wer bei uns eine eigene Seite hat, wird beim ersten Mal dorthin verlinkt.
 * So führt jede Geschichte ins Archiv, ohne dass jemand die Links von Hand setzt.
 */
defined( 'ABSPATH' ) || exit;

/** Wer in den Texten anders heißt als in unserem Archiv. */
const DCT_NAMEN_AUCH = array( 'Kalle Del’Haye' => 'karl-del-haye', 'Uli Sude' => 'ulrich-sude' );

/** Alle mit eigener Seite: voller Name => Kürzel, bei Trainern leer. Wer beides war, zählt als Spieler. */
function dct_namen() {
	static $aus = null;
	if ( null === $aus ) {
		$aus = array_fill_keys( array_column( dct_trainer_liste(), 0 ), '' );
		foreach ( dct_spieler_alle() as $id => $s ) {
			$aus[ $s['name'] ] = (string) $id;
		}
		foreach ( dct_gladbacher() as $id => $e ) {
			$aus[ $e['n'] ] = (string) $id;
		}
		foreach ( DCT_NAMEN_AUCH as $name => $id ) {
			if ( isset( dct_gladbacher()[ $id ] ) ) {
				$aus[ $name ] = $id;
			}
		}
	}
	return $aus;
}

/** Die Seite zu einem vollen Namen, leer ohne. Mit $trainer geht es um ihn als Trainer. */
function dct_namen_url( $name, $trainer = false ) {
	$id  = dct_namen()[ $name ] ?? null;
	$url = $id && ! $trainer ? dct_gladbacher_url( $id ) : '';
	$url = $url || ! $id || $trainer ? $url : dct_spieler_url( $id );
	return $url || null === $id ? $url : dct_bank_url( $name );
}

/**
 * Das Suchmuster: lange Namen zuerst, dazwischen darf ein Spitzname stehen wie in „Ludwig „Luggi“ Müller“, am Ende ein s.
 * Namen aus nur einem Wort wären zu oft jemand anderes.
 */
function dct_namen_muster() {
	static $muster = null;
	if ( null === $muster ) {
		$namen = array_filter( array_map( 'strval', array_keys( dct_namen() ) ), fn( $n ) => str_contains( $n, ' ' ) );
		usort( $namen, fn( $a, $b ) => strlen( $b ) <=> strlen( $a ) );
		$muster = '/(?<![\pL\d-])(' . implode( '|', array_map( function ( $n ) {
			$worte = array_map( fn( $w ) => preg_quote( $w, '/' ), explode( ' ', $n ) );
			return array_shift( $worte ) . '(?: „[^“<]{2,20}“)?[ \x{a0}]' . implode( '[ \x{a0}]', $worte );
		}, $namen ) ) . ')s?(?![\pL\d-])/u';
	}
	return $muster;
}

/** Ein Absatz mit Links auf die Namen, die in $war noch fehlen. Was schon in einem Link oder in eckigen Klammern steht, bleibt. */
function dct_namen_absatz( $html, &$war ) {
	$im_link = 0;
	$neu     = '';
	foreach ( preg_split( '/(<[^>]+>|\[[^\]]+\])/', $html, -1, PREG_SPLIT_DELIM_CAPTURE ) as $stueck ) {
		if ( '' === $stueck || '<' === $stueck[0] || '[' === $stueck[0] ) {
			$im_link += str_starts_with( $stueck, '<a ' ) ? 1 : ( '</a>' === $stueck ? -1 : 0 );
		} elseif ( ! $im_link ) {
			$stueck = preg_replace_callback( dct_namen_muster(), function ( $m ) use ( &$war ) {
				$name = (string) preg_replace( array( '/ „[^“]+“/u', '/\x{a0}/u' ), array( '', ' ' ), $m[1] );
				$url  = isset( $war[ $name ] ) ? '' : dct_namen_url( $name );
				$war[ $name ] = true;
				return $url ? '<a class="wer" href="' . esc_url( $url ) . '">' . $m[0] . '</a>' : $m[0];
			}, $stueck ) ?? $stueck;
		}
		$neu .= $stueck;
	}
	return $neu;
}

/** Ein fester Satz als HTML, jeder Name darin mit Link. */
function dct_namen_satz( $text ) {
	$war = array();
	return dct_namen_absatz( esc_html( $text ), $war );
}

/** Verlinkt im Inhalt eines Beitrags jeden Namen einmal, nur in Absätzen, nie in einem Link und nicht mehr bei den Quellen. */
function dct_namen_verlinken( $inhalt ) {
	$teile = preg_split( '#(?=<h[2-4][^>]*>\s*Quellen)#u', $inhalt, 2 );
	$war   = array();
	$text  = preg_replace_callback( '#(<!-- wp:paragraph[^>]*-->\s*<p[^>]*>)(.*?)(</p>)#s', function ( $t ) use ( &$war ) {
		return $t[1] . dct_namen_absatz( $t[2], $war ) . $t[3];
	}, $teile[0] );
	return ( $text ?? $teile[0] ) . ( $teile[1] ?? '' );
}

add_filter( 'the_content', fn( $inhalt ) => is_singular( 'post' ) && in_the_loop() && is_main_query() ? dct_namen_verlinken( $inhalt ) : $inhalt, 6 );
