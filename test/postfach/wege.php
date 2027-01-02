<?php
// Nur für die Testumgebung: Ports des Test-Mailservers. „localhost“ kann alles, der Port 12993 nur das Nötigste.
add_filter( 'fdp_wege', function ( $wege, $art ) {
	if ( $art === 'smtp' ) {
		return array( array( 11999, 'ssl' ), array( 11587, 'starttls' ), array( 11465, 'ssl' ) );
	}
	return get_option( 'fdp_test_schmal' ) ? array( array( 12143, 'starttls' ) ) : array( array( 11999, 'ssl' ), array( 11993, 'ssl' ) );
}, 10, 2 );
// Das Postfach der Testwebsite gehört zu example.org, die Website selbst läuft auf 127.0.0.1.
add_filter( 'dcw_nl_domain', fn() => 'example.org' );
