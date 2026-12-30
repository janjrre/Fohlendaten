/* Gladbach gegen alle: Übersicht sortieren, auf der Seite eines Gegners das angetippte Spiel groß zeigen. */
( () => {
	const liste = document.querySelector( '.duelle-alle__liste ol' ), leiste = document.querySelector( '.duelle-alle .trainer__sort' );
	if ( liste && leiste ) {
		const zeilen = [ ...liste.children ], hinweis = document.querySelector( '[data-hinweis]' );
		leiste.hidden = false;
		leiste.addEventListener( 'click', ( e ) => {
			const k = e.target.closest( 'button' );
			if ( ! k ) return;
			// Die Reihenfolge steht in der Adresse, damit sie nach „Zurück“ noch da ist.
			history.replaceState( history.state, '', k.dataset.sort === 'n' ? location.pathname + location.search : `#${ k.dataset.sort }` );
			const nach = k.dataset.sort, sinn = nach === 'abc' ? 1 : -1;
			leiste.querySelectorAll( 'button' ).forEach( ( b ) => b.setAttribute( 'aria-pressed', b === k ) );
			liste.append( ...[ ...zeilen ].sort( ( a, b ) => sinn * ( a.dataset[ nach ] - b.dataset[ nach ] ) || ( nach === 'q' ? b.dataset.p - a.dataset.p || b.dataset.n - a.dataset.n : 0 ) ) );
			hinweis.hidden = nach !== 'q';
			liste.querySelector( '.ist-strich' )?.classList.remove( 'ist-strich' );
			if ( nach === 'q' ) liste.querySelector( '[data-q="-1"]' )?.classList.add( 'ist-strich' );
		} );
		if ( [ '#q', '#abc' ].includes( location.hash ) ) leiste.querySelector( `[data-sort="${ location.hash.slice( 1 ) }"]` ).click();
	}
	const feld = document.querySelector( '.gegen__feld' ), karte = document.querySelector( '.gegen__karte' );
	if ( ! feld || ! karte ) return;
	document.querySelector( '.gegen__spiele .unterzeile' ).insertAdjacentHTML( 'beforeend', ' <span class="gegen__tippe">Tippe ein Ergebnis an.</span>' );
	const zeige = ( z ) => {
		const s = document.getElementById( `d-${ z.dataset.i }` ), p = s.querySelector( 'p' ), link = p.querySelector( 'a' ), text = karte.querySelector( '[data-text]' );
		feld.querySelector( '.ist-da' )?.classList.remove( 'ist-da' );
		z.classList.add( 'ist-da' );
		karte.querySelector( 'b' ).textContent = z.textContent;
		karte.querySelector( '[data-ort]' ).textContent = p.firstChild.textContent;
		text.textContent = p.querySelector( 'small' ).textContent;
		if ( link ) text.append( document.createElement( 'br' ), link.cloneNode( true ) );
	};
	feld.addEventListener( 'click', ( e ) => { const z = e.target.closest( '[data-i]' ); if ( z ) zeige( z ); } );
	feld.addEventListener( 'pointerover', ( e ) => { const z = e.target.closest( '[data-i]' ); if ( z && e.pointerType === 'mouse' ) zeige( z ); } );
} )();
