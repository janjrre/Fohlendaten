// Stadionheft: drucken, auf Wunsch mit weißem Grund, und zwei Knöpfe zum Blättern. Gespeichert wird nichts.
( function () {
	var rolle = document.querySelector( '.heft__rolle' ), knoepfe = document.querySelectorAll( '.heft [data-weg]' );
	var drucken = document.querySelector( '[data-drucken]' );
	if ( ! rolle ) return;
	var sparen = document.querySelector( '[data-sparen]' );
	sparen.addEventListener( 'change', function () { rolle.classList.toggle( 'ist-sparsam', sparen.checked ); } );
	drucken.addEventListener( 'click', function () { window.print(); } );
	function stand() {
		// Nicht disabled: Ein gesperrter Knopf verliert den Fokus.
		knoepfe[ 0 ].setAttribute( 'aria-disabled', rolle.scrollLeft < 4 );
		knoepfe[ 1 ].setAttribute( 'aria-disabled', rolle.scrollLeft > rolle.scrollWidth - rolle.clientWidth - 4 );
	}
	knoepfe.forEach( function ( k ) {
		k.addEventListener( 'click', function () {
			if ( 'true' === k.getAttribute( 'aria-disabled' ) ) return;
			var seite = rolle.querySelector( 'li' ).offsetWidth;
			// Am Handy eine Seite, am Computer eine Doppelseite.
			rolle.scrollBy( { left: k.dataset.weg * seite * ( rolle.clientWidth > 2 * seite ? 2 : 1 ), behavior: matchMedia( '(prefers-reduced-motion: reduce)' ).matches ? 'auto' : 'smooth' } );
		} );
	} );
	rolle.addEventListener( 'scroll', stand, { passive: true } );
	window.addEventListener( 'resize', stand );
	stand();
} )();
