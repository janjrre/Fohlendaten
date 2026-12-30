<?php
// Nur für den Test: /tippspiel/?tipps=1 zeigt die Seite so, wie sie nach vielen Tipps aussieht. Die Rechnung hat dann auch die gespielten Spiele getippt, und im Browser liegen eigene Tipps dazu.
add_filter( 'option_dct_tipps', 'test_tipps' );
add_filter( 'default_option_dct_tipps', 'test_tipps' );
function test_tipps( $alle ) {
	if ( ! isset( $_GET['tipps'] ) || ! function_exists( 'dct_tipp_nr' ) || ! dct_saison() ) {
		return $alle;
	}
	$alle = is_array( $alle ) ? $alle : array();
	foreach ( dct_saison()['spiele'] as $i => $s ) {
		$nr = dct_tipp_nr( $s, dct_saison()['jahr'] );
		if ( $s['tore'] && $nr ) {
			$alle[ $nr ] = array( 'rechnung' => $s['pokal'] ? null : array( array( 1, 0 ), array( 2, 1 ), array( 1, 2 ) )[ $i % 3 ], 'tore' => $s['tore'], 'zeit' => $s['zeit'] );
		}
	}
	return $alle;
}
add_action( 'wp_head', function () {
	if ( ! isset( $_GET['tipps'] ) || ! is_page( 'tippspiel' ) ) {
		return;
	}
	$code  = '';
	$offen = 0;
	foreach ( dct_tipp_daten() as $i => $s ) {
		// Jeder dritte Tipp trifft genau, dazu die ersten zwei offenen Spiele.
		$t     = $s['tore'] && 0 === $i % 3 ? $s['tore'] : array( 2, $i % 2 );
		$code .= $s['tore'] || ++$offen < 3 ? dct_tipp_kurz( $s['nr'] ) . base_convert( (string) $t[0], 10, 36 ) . base_convert( (string) $t[1], 10, 36 ) : '';
	}
	echo '<script>localStorage.getItem( "fd-tipps" ) || localStorage.setItem( "fd-tipps", ' . wp_json_encode( $code ) . ' );</script>';
}, 1 );
