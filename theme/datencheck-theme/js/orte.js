/* Gladbachs Orte: Der Ort, den du gerade liest, leuchtet auf der Karte. */
( () => {
	const karte = document.querySelector( '.orte__karte ol' ), blatt = karte?.parentElement;
	if ( ! karte || ! window.IntersectionObserver ) return;

	// Auf einer Karte tippt man zuerst auf den Punkt: Liegt einer in der Nähe, zählt der nächste.
	const nah = ( e ) => [ ...karte.children ].map( ( li ) => { const r = li.querySelector( 'i' ).getBoundingClientRect(); return [ Math.hypot( e.clientX - r.left - r.width / 2, e.clientY - r.top - r.height / 2 ), li.querySelector( 'a' ) ]; } ).sort( ( a, b ) => a[ 0 ] - b[ 0 ] ).find( ( [ weit ] ) => weit < 26 )?.[ 1 ];
	// Am Handy schiebt der Browser einen Tipp neben den Punkt auf den nächsten Link. Wo der Finger wirklich war, steht nur im pointerdown.
	let finger = null;
	const darin = ( a ) => [ ...a.getClientRects() ].some( ( r ) => finger.clientX >= r.left && finger.clientX <= r.right && finger.clientY >= r.top && finger.clientY <= r.bottom );
	blatt.addEventListener( 'pointerdown', ( e ) => { finger = { clientX: e.clientX, clientY: e.clientY }; }, true );
	blatt.addEventListener( 'click', ( e ) => {
		const a = e.target.closest( 'a' ), wohin = ! e.isTrusted || ! e.detail || ( a && ( ! finger || darin( a ) ) ) ? null : nah( finger || e );
		if ( ! wohin || wohin === a ) return;
		e.preventDefault();
		wohin.click();
	} );
	blatt.addEventListener( 'pointermove', ( e ) => { if ( e.pointerType === 'mouse' ) blatt.style.cursor = nah( e ) ? 'pointer' : ''; } );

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
