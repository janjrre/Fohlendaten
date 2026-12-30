/* Spieltag live: fragt einmal je Minute die eigene Website, solange gespielt wird und die Seite zu sehen ist. Rechnet dann aus, was die Stände für Gladbach bedeuten. */
( () => {
	const feld = document.querySelector( '[data-spieltag]' );
	if ( ! feld ) return;
	const uhr = document.querySelector( '[data-uhr]' ), ansage = document.querySelector( '[data-ansage]' );
	let stand = JSON.parse( feld.dataset.stand ), daten = stand.daten, wecker = 0, zuletzt = 0, gerechnet = '', wert = 0, gezeigt = '';
	const hundert = ( w ) => { const r = Math.round( w * 100 ); return w > 0 && ! r ? '<1' : w < 1 && r === 100 ? '>99' : `${ r }`; };
	/* Zählt die Stände, als wäre jetzt Schluss, und spielt den Rest der Saison durch. */
	const rechne = () => {
		const ziel = feld.querySelector( '[data-ab]' ), fest = Object.entries( stand.fest || {} ), schluessel = stand.spur + JSON.stringify( fest );
		if ( ! ziel || ! daten || ! fest.length || ! window.dctLaeufe ) return;
		const zeige = () => { ziel.textContent = hundert( wert ); ziel.closest( 'li' ).removeAttribute( 'data-rechnet' ); };
		if ( gerechnet === schluessel ) return zeige();
		const start = [ ...daten.start ], weg = new Set();
		fest.forEach( ( [ nr, [ x, y ] ] ) => {
			const [ h, a ] = daten.rest[ nr ];
			weg.add( +nr );
			start[ h ] += ( x > y ? 3e6 : x === y ? 1e6 : 0 ) + ( x - y ) * 1000 + x;
			start[ a ] += ( y > x ? 3e6 : x === y ? 1e6 : 0 ) + ( y - x ) * 1000 + y;
		} );
		window.dctLaeufe( { ...daten, start, rest: daten.rest.filter( ( _, i ) => ! weg.has( i ) ) }, new Map(), ( ab ) => { wert = ab; gerechnet = schluessel; zeige(); } );
	};
	/* Bis zu 15 Sekunden Zufall, sonst fragen beim Anpfiff alle offenen Seiten in derselben Sekunde. */
	const plane = ( sekunden ) => { clearTimeout( wecker ); if ( sekunden ) wecker = setTimeout( frage, ( Math.min( sekunden, 3600 ) + Math.random() * 15 ) * 1000 ); };
	/* „Tor! Gladbach 1, Bayern 0“ für Screenreader. */
	const sage = ( e, war ) => {
		const wer = e.querySelector( 'p' ).textContent.split( ' – ' ), tore = e.dataset.stand.split( ':' ), summe = ( s ) => s.split( ':' ).reduce( ( a, b ) => a + +b, 0 );
		ansage.textContent = `${ summe( e.dataset.stand ) > summe( war ) ? 'Tor!' : 'Neuer Stand:' } ${ wer.map( ( w, i ) => `${ w } ${ tore[ i ] }` ).join( ', ' ) }`;
	};
	const staende = () => new Map( [ ...feld.querySelectorAll( '[data-paar]' ) ].map( ( e ) => [ e.dataset.paar, e ] ) );
	const frage = async () => {
		if ( document.hidden ) return;
		zuletzt = Date.now();
		try {
			const antwort = await fetch( `${ feld.dataset.spieltag }&spur=${ stand.spur }`, { credentials: 'same-origin' } );
			if ( ! antwort.ok ) throw new Error( antwort.status );
			const neu = await antwort.json();
			daten = neu.daten || daten;
			if ( neu.html && neu.html !== gezeigt ) {
				const alt = staende();
				feld.innerHTML = gezeigt = neu.html;
				staende().forEach( ( e, paar ) => {
					const war = alt.get( paar )?.dataset.stand;
					if ( ! war || war === e.dataset.stand ) return;
					e.classList.add( 'ist-neu' );
					if ( e.classList.contains( 'ist-wir' ) ) sage( e, war );
				} );
			}
			uhr.textContent = neu.uhr || '';
			uhr.hidden = ! neu.uhr;
			stand = neu;
			rechne();
			plane( stand.takt );
		} catch ( e ) { plane( 60 ); /* Beim nächsten Mal klappt es vielleicht wieder. */ }
	};
	document.addEventListener( 'visibilitychange', () => { if ( ! document.hidden && stand.takt && Date.now() - zuletzt > 50000 ) frage(); } );
	rechne();
	if ( stand.takt === 60 ) frage(); else plane( stand.takt );
} )();
