/* Eine Spielzeit: Regler über Kurve und Toren, daneben das Spiel. Pfeiltasten gehen auch. */
( () => {
	const lauf = document.querySelector( '.lauf' ), regler = lauf?.querySelector( 'input' );
	if ( ! regler ) return;
	const $ = ( s ) => lauf.querySelector( s ), spiele = [ ...document.querySelectorAll( '.zeit__spiele li[data-platz]' ) ], tore = [ ...lauf.querySelectorAll( '.lauf__tore i' ) ], zettel = $( '[data-zettel]' );
	const zeige = () => {
		const i = +regler.value, s = spiele[ i ], platz = `Danach Platz ${ s.dataset.platz }`, gegner = s.querySelector( 'p' ).firstChild.textContent, erg = s.querySelector( 'b' ).textContent;
		lauf.style.setProperty( '--i', i );
		tore.forEach( ( t, n ) => t.classList.toggle( 'ist-da', n === i ) );
		$( '[data-nummer]' ).textContent = `${ i + 1 }. Spiel`;
		$( '.lauf__ergebnis b' ).textContent = erg;
		$( '.lauf__ergebnis span' ).textContent = gegner;
		$( '[data-text]' ).textContent = s.querySelector( 'small' ).textContent;
		$( '[data-platz]' ).textContent = platz;
		if ( zettel ) zettel.href = s.querySelector( 'a' ).href;
		regler.setAttribute( 'aria-valuetext', `${ i + 1 }. Spiel, ${ erg } ${ gegner }. ${ platz }` );
	};
	regler.hidden = false;
	regler.addEventListener( 'input', zeige );
	// Mit der Maus reicht es, darüberzufahren.
	regler.addEventListener( 'pointermove', ( e ) => {
		if ( e.pointerType !== 'mouse' || e.buttons ) return;
		const r = regler.getBoundingClientRect(), i = Math.min( spiele.length - 1, Math.max( 0, Math.floor( ( e.clientX - r.left ) / r.width * spiele.length ) ) );
		if ( i !== +regler.value ) { regler.value = i; zeige(); }
	} );
	zeige();

	const knopf = $( '[data-bild]' ), d = knopf?.dataset, liste = tore.map( ( t ) => [ +t.style.getPropertyValue( '--t' ), +t.style.getPropertyValue( '--g' ) ] );
	if ( ! knopf || ! window.dctBild ) return;
	knopf.hidden = false;
	knopf.addEventListener( 'click', () => window.dctBild( {
		ueber: `Gladbach ${ d.saison }`, zahl: `${ d.platzEnde }.`, satz: d.satz, datei: `gladbach-${ d.saison.replace( '/', '-' ) }`, text: `Gladbach ${ d.saison }: ${ d.satz }.`,
		grafikHoehe: 330,
		grafik: ( c, b, h, f ) => {
			// Jedes Kästchen ein Tor, wie auf der Seite
			const oben = Math.max( ...liste.map( ( x ) => x[ 0 ] ) ), unten = Math.max( ...liste.map( ( x ) => x[ 1 ] ) ), u = Math.min( b / liste.length, ( h - 6 ) / ( oben + unten ) ), k = u * .8;
			const satz = ( n, x, y, r, farbe ) => { c.fillStyle = farbe; for ( let i = 0; i < n; i++ ) c.fillRect( x, y + r * i * u, k, k ); };
			const null0 = h - unten * u - 3;
			liste.forEach( ( [ t, g ], i ) => { satz( t, i * u, null0 - k - 3, -1, f.GRUEN ); satz( g, i * u, null0 + 3, 1, f.MATT ); } );
		},
	} ) );
} )();
