<?php
// Nur für die Testumgebung: ?mess=2 scrollt zwei Bildschirme weit, misst die Seite und schreibt das Ergebnis in eine Datei.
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
	addEventListener( 'load', () => setTimeout( () => {
		const d = document.documentElement, p = new URLSearchParams( location.search ), i = +p.get( 'mess' );
		d.style.scrollBehavior = 'auto';
		scrollTo( 0, i * innerHeight * .9 );
		const zuBreit = [ ...document.querySelectorAll( 'body *' ) ].filter( e => { const r = e.getBoundingClientRect(); return r.width && r.right > d.clientWidth + 1 && ! e.closest( '.wp-block-table, .screen-reader-text, .dcw-unsichtbar, .strahl' ); } ).slice( 0, 3 ).map( e => e.tagName + '.' + e.className );
		setTimeout( () => fetch( '/?messwert=' + encodeURIComponent( JSON.stringify( { lauf: p.get( 'lauf' ), breit: d.clientWidth, inhalt: d.scrollWidth, hoch: d.scrollHeight, schirm: innerHeight, zuBreit, schrift: document.fonts.check( '900 20px "Sofia Sans Extra Condensed"' ) } ) ) ), 500 );
	}, 300 ) );
	</script>
	<?php
}, 99 );
