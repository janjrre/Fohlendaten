/* Gladbachs Orte: Der Ort, den du gerade liest, leuchtet auf der Karte. */
( () => {
	const karte = document.querySelector( '.orte__karte ol' );
	if ( ! karte || ! window.IntersectionObserver ) return;
	const zeigt = ( id ) => karte.querySelectorAll( 'li' ).forEach( ( li ) => {
		const a = li.querySelector( 'a' ), hier = a.hash === '#' + id;
		li.classList.toggle( 'ist-hier', hier );
		if ( hier ) a.setAttribute( 'aria-current', 'location' );
		else a.removeAttribute( 'aria-current' );
	} );
	// Gelesen wird, was die Mitte des Bildschirms kreuzt.
	const blick = new IntersectionObserver( ( wer ) => wer.forEach( ( e ) => e.isIntersecting && zeigt( e.target.id ) ), { rootMargin: '-45% 0px -54% 0px' } );
	document.querySelectorAll( '.orte__ort' ).forEach( ( o ) => {
		blick.observe( o );
		// Am Handy steht die Karte oben: Wer von einem Ort zurückspringt, sieht ihn dort leuchten.
		o.querySelector( '.orte__zurueck' )?.addEventListener( 'click', () => zeigt( o.id ) );
	} );
} )();
