/* Alle Gladbacher: Name eintippen oder Position wählen, der Rest der Wand tritt zurück. */
( () => {
	const wand = document.querySelector( '.wand' ), feld = document.getElementById( 'w-name' );
	if ( ! wand || ! feld ) return;
	const glatt = ( s ) => s.toLowerCase().replace( /ä/g, 'ae' ).replace( /ö|ø/g, 'oe' ).replace( /ü/g, 'ue' ).replace( /ß/g, 'ss' ).normalize( 'NFD' ).replace( /[^a-z ]/g, '' );
	const leute = [ ...wand.querySelectorAll( '.wand__zeit li' ) ].map( ( li ) => ( { li, name: glatt( li.textContent ), ohne: glatt( li.textContent ).replace( /([aou])e/g, '$1' ), pos: li.dataset.pos } ) );
	const zeiten = [ ...wand.querySelectorAll( '.wand__zeit' ) ], knoepfe = [ ...wand.querySelectorAll( '[data-pos][aria-pressed]' ) ], stand = wand.querySelector( '[data-stand]' );
	let pos = '', gleich = 0;
	const zeige = () => {
		const wort = glatt( feld.value.trim() );
		let da = 0, sonst = 0;
		leute.forEach( ( { li, name, ohne, pos: p } ) => { const passt = ! wort || ` ${ name }`.includes( ` ${ wort }` ) || ` ${ ohne }`.includes( ` ${ wort }` ); li.hidden = ! passt || ( pos && ( 'lang' === pos ? ! ( 'lang' in li.dataset ) : p !== pos ) ); if ( ! li.hidden ) da++; else if ( passt ) sonst++; } );
		zeiten.forEach( ( z ) => { z.hidden = ! z.querySelector( 'li:not([hidden])' ); } );
		wand.classList.toggle( 'ist-gefiltert', !! wort );
		clearTimeout( gleich );
		gleich = setTimeout( () => { stand.textContent = ! wort && ! pos ? '' : da ? `${ da } Gladbacher` : sonst && 'lang' === pos ? 'So ausführlich haben wir noch niemanden mit diesem Namen erzählt.' : sonst ? `Auf dieser Position heißt niemand so, auf den anderen ${ 1 === sonst ? 'einer' : sonst }.` : 'Niemand mit diesem Namen. Vielleicht fehlt er uns noch.'; }, 150 );
	};
	feld.addEventListener( 'input', zeige );
	feld.form.addEventListener( 'submit', ( e ) => { e.preventDefault(); const eins = wand.querySelector( '.wand__zeit:not([hidden]) li:not([hidden]) a' ); if ( eins && feld.value.trim() ) location.href = eins.href; } );
	knoepfe.forEach( ( k ) => k.addEventListener( 'click', () => { pos = k.dataset.pos; knoepfe.forEach( ( x ) => x.setAttribute( 'aria-pressed', String( x === k ) ) ); zeige(); } ) );
	if ( feld.value ) zeige();
} )();
