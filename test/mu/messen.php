<?php
// Nur für die Testumgebung: ?mess=9 scrollt bis zu neun Bildschirme weit, misst jedes Mal und wartet, bis das Bild gemacht ist.
// So lässt sich Safari im iPhone-Simulator ohne Fernsteuerung prüfen.
add_action( 'init', function () {
	if ( isset( $_GET['messwert'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		$wert = json_decode( wp_unslash( $_GET['messwert'] ), true ); // phpcs:ignore WordPress.Security
		if ( is_array( $wert ) ) {
			file_put_contents( WP_CONTENT_DIR . '/messwerte.log', wp_json_encode( $wert ) . "\n", FILE_APPEND | LOCK_EX );
		}
		status_header( 204 );
		exit;
	}
} );
add_action( 'wp_footer', function () {
	if ( ! isset( $_GET['mess'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return;
	}
	?>
	<script>
	addEventListener( 'load', () => setTimeout( async () => {
		const d = document.documentElement, p = new URLSearchParams( location.search ), lauf = p.get( 'lauf' ), hoechstens = +p.get( 'mess' ), warte = ms => new Promise( r => setTimeout( r, ms ) );
		d.style.scrollBehavior = 'auto';
		if ( p.get( 'auf' ) ) document.querySelectorAll( p.get( 'auf' ) ).forEach( e => { e.open = true; } );
		for ( let i = 0; i <= hoechstens; i++ ) {
			const oben = i * innerHeight * .85;
			scrollTo( 0, oben );
			await warte( 600 );
			const zuBreit = [ ...document.querySelectorAll( 'body *' ) ].filter( e => { const r = e.getBoundingClientRect(); return r.width && r.right > d.clientWidth + 1 && ! e.closest( '.wp-block-table, .screen-reader-text, .dcw-unsichtbar, .strahl' ); } ).slice( 0, 3 ).map( e => e.tagName + '.' + e.className );
			const letztes = i === hoechstens || scrollY + innerHeight >= d.scrollHeight - 2;
			await fetch( '/?messwert=' + encodeURIComponent( JSON.stringify( { lauf: lauf + '-' + ( i + 1 ), letztes, breit: d.clientWidth, inhalt: d.scrollWidth, hoch: d.scrollHeight, schirm: innerHeight, zuBreit, schrift: document.fonts.check( '900 20px "Sofia Sans Extra Condensed"' ) } ) ) );
			if ( letztes ) return;
			// Erst weiter, wenn das Bild gemacht ist.
			for ( let n = 0; n < 150; n++ ) {
				if ( ( await ( await fetch( '/wp-content/weiter.txt?' + Math.random() ) ).text() ).trim() === lauf + '-' + ( i + 1 ) ) break;
				await warte( 120 );
			}
		}
	}, 300 ) );
	</script>
	<?php
}, 99 );
