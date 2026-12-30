/* Trainer nach Amtszeit oder nach Punkten sortieren. */
( () => {
	const liste = document.querySelector( '.trainer__liste' ), leiste = document.querySelector( '.trainer__sort' );
	if ( ! liste || ! leiste ) return;
	const zeit = [ ...liste.children ], punkte = [ ...zeit ].sort( ( a, b ) => b.dataset.punkte - a.dataset.punkte );
	leiste.hidden = false;
	leiste.addEventListener( 'click', ( e ) => {
		const k = e.target.closest( 'button' );
		if ( ! k ) return;
		leiste.querySelectorAll( 'button' ).forEach( ( b ) => b.setAttribute( 'aria-pressed', b === k ) );
		liste.append( ...( k.dataset.sort === 'punkte' ? punkte : zeit ) );
	} );
} )();
