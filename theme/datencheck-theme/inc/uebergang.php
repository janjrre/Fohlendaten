<?php
/**
 * Weiche Übergänge: Wer auf einen Beitrag tippt, sieht dessen Foto von der Kachel an seinen Platz im Beitrag wandern.
 *
 * Browser ohne diese Technik wechseln die Seite wie immer. Wer im System „weniger Bewegung“ eingestellt hat, auch.
 * Das Skript steht im Kopf der Seite, weil der Browser es braucht, bevor er zum ersten Mal zeichnet.
 */
defined( 'ABSPATH' ) || exit;

// Die Erlaubnis steht vor allen anderen Regeln. Lädt der Browser erst eine Datei ohne sie, bricht er den Übergang ab.
add_action( 'wp_head', function () {
	echo "<style>@media (prefers-reduced-motion:no-preference){@view-transition{navigation:auto}}</style>\n";
	if ( ! is_front_page() && ! is_archive() && ! is_home() && ! is_singular( 'post' ) && ! is_search() ) {
		return;
	}
	wp_print_inline_script_tag(
		"( () => {
	const sichtbar = ( b ) => { const r = b?.getBoundingClientRect(); return r && r.width && r.bottom > 0 && r.top < innerHeight ? b : null; };
	const auf = ( url ) => sichtbar( [ ...document.querySelectorAll( 'main article a[href], main .aufmacher a[href]' ) ].find( ( a ) => a.href === url )?.closest( 'article, .aufmacher' )?.querySelector( 'img' ) );
	const oben = () => sichtbar( document.querySelector( '.auftakt__foto img' ) );
	const nimm = ( e, url ) => {
		const b = url && ( auf( url ) || oben() );
		if ( ! e.viewTransition || ! b ) return;
		b.style.viewTransitionName = 'foto';
		e.viewTransition.finished.finally( () => { b.style.viewTransitionName = ''; } );
	};
	addEventListener( 'pageswap', ( e ) => nimm( e, e.activation?.entry?.url ) );
	addEventListener( 'pagereveal', ( e ) => nimm( e, self.navigation?.activation?.from?.url ) );
} )();"
	);
}, 1 );

/**
 * Seiten schon holen, wenn der Zeiger auf dem Link steht oder der Link auf dem Handy eine Weile zu sehen ist. Nur der Text, keine Bilder.
 */
add_filter( 'wp_speculation_rules_configuration', function ( $wie ) {
	return is_array( $wie ) ? array( 'mode' => 'prefetch', 'eagerness' => 'moderate' ) : $wie;
} );
