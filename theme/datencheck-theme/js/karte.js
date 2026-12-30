/* Schusskarte: Tore antippen oder mit den Pfeilen der Reihe nach durchgehen. */
document.querySelectorAll( '.karte' ).forEach( ( k ) => {
	const tore = [ ...k.querySelectorAll( '.tor' ) ], svg = k.querySelector( 'svg' ), bahn = k.querySelector( '.bahn' ), wahl = k.querySelector( '.karte__wahl' );
	const ruhig = matchMedia( '(prefers-reduced-motion:reduce)' ).matches;
	let jetzt = -1;
	const zeige = ( n ) => {
		tore[ jetzt ]?.classList.remove( 'ist-gewaehlt' );
		jetzt = ( n + tore.length ) % tore.length;
		const t = tore[ jetzt ], x = +t.getAttribute( 'cx' ), y = +t.getAttribute( 'cy' );
		t.classList.add( 'ist-gewaehlt' );
		svg.append( t );
		/* Bis zur Torlinie, etwas zur Mitte des Tores hin. Wohin der Ball genau flog, steht nicht in den Daten. */
		bahn.setAttribute( 'd', `M${ x } ${ y }L26 2` );
		const l = bahn.getTotalLength();
		if ( ! ruhig ) bahn.animate?.( [ { strokeDasharray: `0 ${ l }` }, { strokeDasharray: `${ l } 0` } ], { duration: 350, easing: 'ease-out' } );
		wahl.querySelector( 'b' ).textContent = `Tor ${ jetzt + 1 } von ${ tore.length }: ${ t.dataset.kopf }`;
		wahl.querySelector( 'span' ).textContent = t.dataset.satz;
	};
	wahl.hidden = false;
	wahl.addEventListener( 'click', ( e ) => { const b = e.target.closest( 'button' ); if ( b ) zeige( jetzt + +b.dataset.weiter ); } );
	/* Es zählt das Tor, das dem Finger am nächsten ist. */
	svg.addEventListener( 'click', ( e ) => {
		const r = svg.getBoundingClientRect(), m = r.width / 52, x = ( e.clientX - r.left ) / m, y = ( e.clientY - r.top ) / m;
		const weit = tore.map( ( t ) => Math.hypot( t.getAttribute( 'cx' ) - x, t.getAttribute( 'cy' ) - y ) ), n = weit.indexOf( Math.min( ...weit ) );
		if ( weit[ n ] * m < 40 ) zeige( n );
	} );
	zeige( 0 );
} );
