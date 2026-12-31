/* Spieler: Übersicht sortieren, auf der Seite eines Spielers das angetippte Spiel groß zeigen. */
( () => {
	const kasten = document.querySelector( '.profis__liste' ), leiste = kasten?.querySelector( '.trainer__sort' );
	if ( leiste ) {
		const zeilen = [ ...kasten.querySelectorAll( 'li' ) ], hinweis = kasten.querySelector( '[data-hinweis]' ), teile = [ ...kasten.querySelectorAll( '.profis__teil, ol' ) ], heim = zeilen.map( ( z ) => z.parentNode );
		const eine = document.createElement( 'ol' ), wie = kasten.querySelector( '.profis__spiele' )?.cloneNode( true );
		// Dieselbe Hülle wie über den Positionen, damit S, U und N in der Spalte der Säulen stehen.
		const reihe = document.createElement( 'div' );
		reihe.className = 'profis__teil profis__teil--eine';
		if ( wie ) reihe.append( wie );
		const minuten = zeilen.map( ( z ) => z.querySelector( 'em' ).innerHTML );
		// Je Reihenfolge: Richtung, was rechts steht, was darüber zu lesen ist. Ohne Wert steht ein Spieler am Ende.
		const arten = {
			min: [ -1, null, '' ],
			note: [ -1, ( d ) => [ ( +d.note ).toLocaleString( 'de-DE', { minimumFractionDigits: 2 } ), 'Note' ], 'Durchschnitt aller Bundesligaspiele dieser Saison, ab 270 Minuten.' ],
			// Gezählt als Tore mal hundert plus Vorlagen, damit bei gleich vielen Toren die Vorlagen entscheiden.
			tore: [ -1, ( d ) => [ Math.floor( d.tore / 100 ), d.tore >= 100 && d.tore < 200 ? 'Tor' : 'Tore' ], 'Nur die Bundesliga. Bei gleich vielen Toren entscheiden die Vorlagen.' ],
			alter: [ -1, ( d ) => [ d.jahre, 'Jahre' ], 'Die Jüngsten zuerst.' ],
			vertrag: [ 1, ( d ) => [ d.vertrag, '' ], 'Wessen Vertrag zuerst endet, steht oben. Leihen laufen bis zu dem Sommer, der dahinter steht.' ],
		};
		const ordne = ( nach ) => {
			const art = arten[ nach ];
			leiste.querySelectorAll( 'button' ).forEach( ( b ) => b.setAttribute( 'aria-pressed', b.dataset.sort === nach ) );
			hinweis.hidden = ! art?.[ 2 ];
			hinweis.textContent = art?.[ 2 ] || '';
			teile.forEach( ( t ) => { t.hidden = !! art; } );
			eine.hidden = ! art;
			reihe.hidden = ! art;
			zeilen.forEach( ( z, i ) => {
				const em = z.querySelector( 'em' ), wert = +z.dataset[ nach ];
				em.innerHTML = minuten[ i ];
				if ( ! art ) heim[ i ].append( z );
				else if ( art[ 1 ] ) {
					const [ zahl, wort ] = wert || nach === 'tore' ? art[ 1 ]( z.dataset ) : [ '–', '' ], klein = document.createElement( 'small' );
					klein.textContent = wort && ` ${ wort }`;
					em.replaceChildren( zahl, klein );
				}
			} );
			if ( art ) eine.append( ...[ ...zeilen ].sort( ( a, b ) => ! +a.dataset[ nach ] - ! +b.dataset[ nach ] || art[ 0 ] * ( a.dataset[ nach ] - b.dataset[ nach ] ) || a.dataset.nr - b.dataset.nr ) );
		};
		reihe.hidden = true;
		kasten.append( reihe, eine );
		eine.hidden = true;
		leiste.hidden = false;
		leiste.addEventListener( 'click', ( e ) => {
			const nach = e.target.closest( 'button' )?.dataset.sort;
			if ( ! nach ) return;
			// Die Reihenfolge steht in der Adresse, damit sie nach „Zurück“ noch da ist.
			history.replaceState( history.state, '', nach === 'teil' ? location.pathname + location.search : `#${ nach }` );
			ordne( nach );
		} );
		if ( arten[ location.hash.slice( 1 ) ] ) ordne( location.hash.slice( 1 ) );
	}
	const feld = document.querySelector( '.einsatz' ), karte = document.querySelector( '.profi__karte' );
	if ( ! feld || ! karte ) return;
	// Die Säulen sind nur zum Ansehen. Vorleseprogramme und Tastatur haben dieselben Spiele in der Liste darunter.
	const wink = document.createElement( 'span' );
	wink.setAttribute( 'aria-hidden', 'true' );
	wink.textContent = ' Tippe ein Spiel an.';
	document.querySelector( '.profi__saison .unterzeile' ).append( wink );
	const zeige = ( z ) => {
		const s = document.getElementById( `p-${ z.dataset.i }` ), p = s.querySelector( 'p' ), link = p.querySelector( 'a:not([data-bericht])' ), text = karte.querySelector( '[data-text]' );
		feld.querySelector( '.ist-da' )?.classList.remove( 'ist-da' );
		z.classList.add( 'ist-da' );
		karte.querySelector( 'b' ).textContent = s.querySelector( 'b' ).textContent;
		karte.querySelector( '[data-gegen]' ).textContent = p.firstChild.textContent;
		text.textContent = p.querySelector( 'small' ).textContent;
		if ( link ) text.append( document.createElement( 'br' ), link.cloneNode( true ) );
	};
	feld.addEventListener( 'click', ( e ) => { const z = e.target.closest( '[data-i]' ); if ( z ) zeige( z ); } );
	feld.addEventListener( 'pointerover', ( e ) => { const z = e.target.closest( '[data-i]' ); if ( z && e.pointerType === 'mouse' ) zeige( z ); } );
} )();
