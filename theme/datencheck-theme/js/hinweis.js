/* Hinweisseite vor dem Start: Die Uhr zählt herunter. Ist es so weit, fragt die Seite ab und zu nach und lädt neu, sobald der Blog da ist. */
( () => {
	const uhr = document.querySelector( '[data-anpfiff]' );
	if ( ! uhr ) return;
	const ziel = Date.parse( uhr.dataset.anpfiff ), felder = [ ...uhr.children ];
	let versuche = 0;
	const frag = () => fetch( location.href, { method: 'HEAD', cache: 'no-store' } ).then( ( a ) => { if ( a.ok ) location.reload(); else throw 0; } ).catch( () => { if ( ++versuche < 90 ) setTimeout( frag, 20000 + Math.random() * 20000 ); } );
	const lauf = () => {
		const minuten = Math.ceil( ( ziel - Date.now() ) / 60000 );
		if ( minuten < 1 ) {
			uhr.textContent = 'Gleich geht es los';
			uhr.classList.add( 'ist-soweit' );
			return setTimeout( frag, 5000 + Math.random() * 15000 );
		}
		[ Math.floor( minuten / 1440 ), Math.floor( minuten % 1440 / 60 ), minuten % 60 ].forEach( ( n, i ) => {
			const wort = felder[ i ].querySelector( 'small' );
			felder[ i ].querySelector( 'b' ).textContent = n;
			wort.textContent = wort.dataset.wort.split( '|' )[ n === 1 ? 0 : 1 ];
		} );
		setTimeout( lauf, ( ziel - Date.now() ) % 60000 + 50 );
	};
	lauf();
} )();
