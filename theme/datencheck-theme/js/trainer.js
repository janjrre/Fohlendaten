/* Trainer nach Amtszeit oder nach Punkten sortieren. */
( () => {
	const liste = document.querySelector( '.trainer__liste' ), leiste = document.querySelector( '.trainer__sort' ), folge = document.querySelector( '.trainer__folge' );
	if ( ! liste || ! leiste ) return;
	const zeit = [ ...liste.children ], punkte = [ ...zeit ].sort( ( a, b ) => b.dataset.punkte - a.dataset.punkte );
	leiste.hidden = false;
	leiste.addEventListener( 'click', ( e ) => {
		const k = e.target.closest( 'button' );
		if ( ! k ) return;
		leiste.querySelectorAll( 'button' ).forEach( ( b ) => b.setAttribute( 'aria-pressed', b === k ) );
		folge.textContent = k.dataset.sort === 'punkte' ? 'Der beste Schnitt steht zuerst. Wer keine zehn Ligaspiele hatte, steht hinten.' : '';
		liste.append( ...( k.dataset.sort === 'punkte' ? punkte : zeit ) );
	} );
} )();
