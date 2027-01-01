<?php
/**
 * Namen in den Beiträgen: Wer bei uns eine eigene Seite hat, wird beim ersten Mal dorthin verlinkt.
 * So führt jede Geschichte ins Archiv, ohne dass jemand die Links von Hand setzt.
 */
defined( 'ABSPATH' ) || exit;

/** Wer in den Texten anders heißt als in unserem Archiv. */
const DCT_NAMEN_AUCH = array( 'Kalle Del’Haye' => 'karl-del-haye', 'Uli Sude' => 'ulrich-sude', 'Iaia Danfa' => 'iaia-manco-danfa' );

/** Namen aus nur einem Wort wären zu oft jemand anderes. Diese vier sind in unseren Texten immer die Gladbacher. */
const DCT_NAMEN_EIN_WORT = array( 'Chiquinho', 'Dante', 'Kahê', 'Raffael' );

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
			if ( isset( dct_gladbacher()[ $id ] ) || isset( dct_spieler_alle()[ $id ] ) ) {
				$aus[ $name ] = $id;
			}
		}
	}
	return $aus;
}

/** Die Seite zu einem vollen Namen, leer ohne. Mit $trainer geht es um ihn als Trainer, dann zählt die Bank. */
function dct_namen_url( $name, $trainer = false ) {
	$id  = dct_namen()[ $name ] ?? null;
	$url = $id && ! $trainer ? dct_gladbacher_url( $id ) : '';
	$url = $url || ! $id || $trainer ? $url : dct_spieler_url( $id );
	return $url || null === $id ? $url : dct_bank_url( $name );
}

/** Das Suchmuster: lange Namen zuerst, dazwischen darf ein Spitzname stehen wie in „Ludwig „Luggi“ Müller“, am Ende ein s. Hinter dem Bindestrich steht oft schon das Zeichen gegen den Umbruch. */
function dct_namen_muster() {
	static $muster = null;
	if ( null === $muster ) {
		$namen = array_filter( array_map( 'strval', array_keys( dct_namen() ) ), fn( $n ) => str_contains( $n, ' ' ) || in_array( $n, DCT_NAMEN_EIN_WORT, true ) );
		usort( $namen, fn( $a, $b ) => strlen( $b ) <=> strlen( $a ) );
		$muster = '/(?<![\pL\d-])(' . implode( '|', array_map( function ( $n ) {
			$worte = array_map( fn( $w ) => str_replace( '\-', '-\x{2060}?', preg_quote( $w, '/' ) ), explode( ' ', $n ) );
			if ( ! isset( $worte[1] ) ) {
				return $worte[0] . '(?![ \x{a0}]\p{Lu})'; // „Raffael Müller“ wäre ein anderer.
			}
			return array_shift( $worte ) . '(?: „[^“<]{2,20}“)?[ \x{a0}]' . implode( '[ \x{a0}]', $worte );
		}, $namen ) ) . ')s?(?![\pL\d-])/u';
	}
	return $muster;
}

/**
 * Ein Absatz mit Links auf die Namen, die in $war noch fehlen. Was schon in einem Link oder in eckigen Klammern steht, bleibt.
 * Wer Spieler und Trainer war, führt zur Trainerseite, wenn $trainer gilt oder „Trainer“ direkt davor steht. $trainer darf auch
 * eine Liste von Namen sein, dann gilt es nur für sie.
 */
function dct_namen_absatz( $html, &$war, $trainer = false ) {
	$im_link = 0;
	$neu     = '';
	foreach ( preg_split( '/(<[^>]+>|\[[^\]]+\])/', $html, -1, PREG_SPLIT_DELIM_CAPTURE ) as $stueck ) {
		if ( '' === $stueck || '<' === $stueck[0] || '[' === $stueck[0] ) {
			$im_link += str_starts_with( $stueck, '<a ' ) ? 1 : ( '</a>' === $stueck ? -1 : 0 );
		} elseif ( ! $im_link ) {
			$stueck = preg_replace_callback( dct_namen_muster(), function ( $m ) use ( &$war, $stueck, $trainer ) {
				$name = (string) preg_replace( array( '/ „[^“]+“/u', '/\x{2060}/u', '/\x{a0}/u' ), array( '', '', ' ' ), $m[1][0] );
				$bank = ( is_array( $trainer ) ? in_array( $name, $trainer, true ) : $trainer ) || preg_match( '/(?<![\pL-])Trainers?[ \x{a0}]$/u', substr( $stueck, 0, (int) $m[0][1] ) );
				$url  = isset( $war[ $name ] ) ? '' : ( $bank ? dct_namen_url( $name, true ) : '' );
				$url  = $url || isset( $war[ $name ] ) ? $url : dct_namen_url( $name );
				$war[ $name ] = true;
				return $url ? '<a class="wer" href="' . esc_url( $url ) . '">' . $m[0][0] . '</a>' : $m[0][0];
			}, $stueck, -1, $n, PREG_OFFSET_CAPTURE ) ?? $stueck;
		}
		$neu .= $stueck;
	}
	return $neu;
}

/**
 * Wen ein Gladbacher nur als Trainer erlebt hat: Für Uwe Rahn ist Jupp Heynckes der Trainer, für Günter Netzer der Mitspieler.
 * Namen aller Trainer aus seinen Spielzeiten, die in keiner davon selbst im Kader standen.
 */
function dct_namen_trainer( $e ) {
	$aus = array();
	foreach ( dct_trainer_liste() as $t ) {
		$amt  = range( dct_spielzeit_von( $t[2] ), $t[3] ? dct_spielzeit_von( $t[3] ) : dct_saison_beginn() );
		$id   = dct_namen()[ $t[0] ] ?? '';
		$kann = dct_gladbacher()[ $id ]['j'] ?? array();
		if ( array_intersect( $amt, $e['j'] ) && ! array_intersect( $kann, $e['j'] ) ) {
			$aus[] = $t[0];
		}
	}
	return array_values( array_unique( $aus ) );
}

/** Ein fester Satz als HTML, jeder Name darin mit Link. */
function dct_namen_satz( $text ) {
	$war = array();
	return dct_namen_absatz( esc_html( $text ), $war );
}

/** Verlinkt im Inhalt eines Beitrags jeden Namen einmal, nur in Absätzen, nie in einem Link und nicht mehr bei den Quellen. Mit $trainer geht es im Beitrag um Trainer. */
function dct_namen_verlinken( $inhalt, $trainer = false ) {
	$teile = preg_split( '#(?=<h[2-4][^>]*>\s*Quellen)#u', $inhalt, 2 );
	$war   = array();
	$text  = preg_replace_callback( '#(<!-- wp:paragraph[^>]*-->\s*<p[^>]*>)(.*?)(</p>)#s', function ( $t ) use ( &$war, $trainer ) {
		return $t[1] . dct_namen_absatz( dct_spiele_im_absatz( $t[2] ), $war, $trainer ) . $t[3];
	}, $teile[0] );
	return ( $text ?? $teile[0] ) . ( $teile[1] ?? '' );
}

add_filter( 'the_content', fn( $inhalt ) => is_singular( 'post' ) && in_the_loop() && is_main_query() ? dct_namen_verlinken( $inhalt, str_contains( get_the_title(), 'Trainer' ) ) : $inhalt, 6 );

// Die Geschichte und die großen Abende sind Seiten aus vielen Kapiteln, da zählt jedes für sich.
add_filter( 'the_content', fn( $inhalt ) => is_page( array( 'geschichte', 'grosse-abende' ) ) && is_main_query() ? implode( '', array_map( 'dct_namen_verlinken', preg_split( '/(?=<h2)/', $inhalt ) ) ) : $inhalt, 6 );
