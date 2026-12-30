/* Spieltag live: fragt einmal je Minute die eigene Website, solange gespielt wird und die Seite zu sehen ist. Rechnet dann aus, was die Stände für Gladbach bedeuten. */
( () => {
	const feld = document.querySelector( '[data-spieltag]' );
	if ( ! feld ) return;
	const uhr = document.querySelector( '[data-uhr]' ), ansage = document.querySelector( '[data-ansage]' );
	let stand = JSON.parse( feld.dataset.stand ), daten = stand.daten, wecker = 0, zuletzt = 0, gerechnet = '', wert = 0;
	const hundert = ( w ) => { const r = Math.round( w * 100 ); return w > 0 && ! r ? '<1' : w < 1 && r === 100 ? '>99' : `${ r }`; };
	/* Zählt die Stände, als wäre jetzt Schluss, und spielt den Rest der Saison durch. */
	const rechne = () => {
		const ziel = feld.querySelector( '[data-ab]' ), fest = Object.entries( stand.fest || {} ), schluessel = stand.spur + JSON.stringify( fest );
		if ( ! ziel || ! daten || ! fest.length || ! window.dctLaeufe ) return;
		const zeige = () => { ziel.textContent = hundert( wert ); ziel.parentElement.removeAttribute( 'data-rechnet' ); };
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
	const plane = ( sekunden ) => { clearTimeout( wecker ); if ( sekunden ) wecker = setTimeout( frage, Math.min( sekunden, 3600 ) * 1000 ); };
	const staende = () => new Map( [ ...feld.querySelectorAll( '[data-paar]' ) ].map( ( e ) => [ e.dataset.paar, e ] ) );
	const frage = async () => {
		if ( document.hidden ) return;
		zuletzt = Date.now();
		try {
			const neu = await ( await fetch( `${ feld.dataset.spieltag }&spur=${ stand.spur }`, { credentials: 'same-origin' } ) ).json();
			if ( neu.html ) {
				const alt = staende();
				daten = neu.daten || daten;
				feld.innerHTML = neu.html;
				staende().forEach( ( e, paar ) => {
					const war = alt.get( paar )?.dataset.stand;
					if ( ! war || war === e.dataset.stand ) return;
					e.classList.add( 'ist-neu' );
					if ( e.classList.contains( 'ist-wir' ) ) ansage.textContent = e.textContent;
				} );
				uhr.textContent = neu.uhr;
				uhr.hidden = ! neu.uhr;
			}
			stand = neu;
			rechne();
		} catch ( e ) { /* Beim nächsten Mal klappt es vielleicht wieder. */ }
		plane( stand.takt );
	};
	document.addEventListener( 'visibilitychange', () => { if ( ! document.hidden && stand.takt && Date.now() - zuletzt > 50000 ) frage(); } );
	rechne();
	if ( stand.takt === 60 ) frage(); else plane( stand.takt );
} )();
