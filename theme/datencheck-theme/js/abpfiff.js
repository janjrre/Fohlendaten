/* Abpfiff: Tabelle und Gladbachs Spiele für jede Minute. Gerechnet wird im Browser, die Tore stehen in der Seite. */
( () => {
	const kopf = document.querySelector( '[data-abpfiff]' ), regler = kopf?.querySelector( 'input' );
	if ( ! regler ) return;
	const d = JSON.parse( kopf.dataset.abpfiff ), $ = ( s ) => document.querySelector( s ), ENDE = +regler.max;
	const punkte = ( a, b ) => a > b ? 3 : a === b ? 1 : 0;
	const stand = ( tore, m ) => [ tore.filter( ( t ) => t > 0 && t <= m ).length, tore.filter( ( t ) => t < 0 && -t <= m ).length ];
	const tabelle = ( m ) => {
		const t = new Map( Object.keys( d.vereine ).map( ( id ) => [ +id, { id: +id, name: d.vereine[ id ], p: 0, t: 0, g: 0 } ] ) );
		for ( const [ h, a, tore ] of d.spiele ) {
			const [ x, y ] = stand( tore, m ), v = t.get( h ), w = t.get( a );
			if ( v ) { v.p += punkte( x, y ); v.t += x; v.g += y; }
			if ( w ) { w.p += punkte( y, x ); w.t += y; w.g += x; }
		}
		return [ ...t.values() ].sort( ( a, b ) => b.p - a.p || ( b.t - b.g ) - ( a.t - a.g ) || b.t - a.t || ( a.name < b.name ? -1 : 1 ) );
	};
	const koerper = $( '.abpfiff__tabelle tbody' ), zeilen = new Map( [ ...koerper.rows ].map( ( z ) => [ +z.dataset.id, z ] ) );
	const spiele = d.spiele.filter( ( s ) => s[ 0 ] === d.wir || s[ 1 ] === d.wir ).map( ( [ h, , tore ] ) => h === d.wir ? tore : tore.map( ( t ) => -t ) ).reverse(), liste = [ ...document.querySelectorAll( '.abpfiff__spiele li' ) ];
	const mal = ( n, eins, viele ) => `${ n } ${ n === 1 ? eins : viele }`;
	const nach = ( m ) => m === ENDE ? 'nach dem Abpfiff' : m === 1 ? 'nach einer Minute' : `nach ${ m } Minuten`;
	const gross = ( s ) => s[ 0 ].toUpperCase() + s.slice( 1 );
	const satz = ( m ) => `${ gross( nach( m ) ) } ${ m === ENDE ? 'ist' : 'wäre' } Gladbach ${ d.worte[ d.reihe[ m - 1 ][ 0 ] - 1 ] }`;
	const lauf = $( '.abpfiff__lauf' ), knoepfe = [ ...kopf.querySelectorAll( '[data-schritt]' ) ];
	const ansage = document.createElement( 'p' );
	ansage.className = 'screen-reader-text';
	ansage.setAttribute( 'role', 'status' );
	lauf.append( ansage );
	let gleich = 0;
	const zeige = () => {
		const m = +regler.value, [ platz, pkt ] = d.reihe[ m - 1 ];
		lauf.style.setProperty( '--i', m - 1 );
		$( '[data-minute]' ).textContent = m === ENDE ? '90+' : m;
		$( '[data-platz]' ).textContent = `${ platz }.`;
		$( '[data-punkte]' ).textContent = pkt;
		$( '[data-satz]' ).textContent = satz( m );
		$( '[data-nach]' ).textContent = nach( m );
		let mehr = 0;
		spiele.forEach( ( tore, i ) => {
			const da = stand( tore, m ), diff = punkte( ...stand( tore, ENDE ) ) - punkte( ...da ), li = liste[ i ];
			mehr += diff;
			li.className = diff < 0 ? 'ist-weg' : diff > 0 ? 'ist-mehr' : '';
			li.querySelector( 'b' ).textContent = da.join( ':' );
			li.querySelector( 'i' ).textContent = diff ? ( diff < 0 ? '−' : '+' ) + Math.abs( diff ) : '';
		} );
		$( '[data-weg]' ).textContent = mehr ? `${ mal( Math.abs( mehr ), 'Punkt', 'Punkte' ) } ${ Math.abs( mehr ) === 1 ? ( mehr < 0 ? 'ging danach verloren' : 'kam danach dazu' ) : mehr < 0 ? 'gingen danach verloren' : 'kamen danach dazu' }` : 'Danach blieb es bei den Punkten';
		tabelle( m ).forEach( ( v, i ) => {
			const z = zeilen.get( v.id );
			z.cells[ 0 ].textContent = i + 1;
			z.cells[ 2 ].textContent = `${ v.t }:${ v.g }`;
			z.cells[ 3 ].firstChild.textContent = v.p;
			if ( koerper.rows[ i ] !== z ) koerper.insertBefore( z, koerper.rows[ i ] );
		} );
		/* Am Rand nicht disabled: Ein gesperrter Knopf verliert den Fokus, und die Tastatur fängt oben auf der Seite neu an. */
		knoepfe.forEach( ( k ) => k.setAttribute( 'aria-disabled', String( +k.dataset.schritt < 0 ? m <= 1 : m >= ENDE ) ) );
		regler.setAttribute( 'aria-valuetext', `${ satz( m ) }. ${ mal( pkt, 'Punkt', 'Punkte' ) }.` );
	};
	const setze = ( m, merken = true ) => { regler.value = m; zeige(); if ( merken ) history.replaceState( history.state, '', `#${ regler.value }` ); };
	const ausAdresse = () => { const m = /^#(\d{1,2})$/.exec( location.hash ); if ( m && +m[ 1 ] >= 1 && +m[ 1 ] <= ENDE ) setze( +m[ 1 ], false ); };
	regler.hidden = false;
	regler.addEventListener( 'input', zeige );
	regler.addEventListener( 'change', () => setze( regler.value ) );
	knoepfe.forEach( ( k ) => { k.hidden = false; k.addEventListener( 'click', () => {
		setze( +regler.value + +k.dataset.schritt );
		clearTimeout( gleich );
		gleich = setTimeout( () => { ansage.textContent = regler.getAttribute( 'aria-valuetext' ); }, 400 );
	} ); } );
	addEventListener( 'hashchange', ausAdresse );
	zeige();
	ausAdresse();

	const knopf = $( '[data-bild]' );
	if ( ! window.dctBild ) return;
	knopf.hidden = false;
	knopf.addEventListener( 'click', () => {
		const m = +regler.value, platz = d.reihe[ m - 1 ][ 0 ], ende = d.reihe.at( -1 )[ 0 ], n = Object.keys( d.vereine ).length;
		window.dctBild( {
			ueber: 'Gladbachs Platz, wenn früher Schluss wäre', zahl: `${ platz }.`, farbe: platz > 15 ? '#fff' : '', satz: m === ENDE ? 'nach dem Abpfiff' : `${ nach( m ) }, am Ende ${ ende }.`, datei: `gladbach-nach-${ m }-minuten`, text: `${ satz( m ) }.${ m === ENDE ? '' : ` Am Ende ist es Platz ${ ende }.` }`,
			grafikHoehe: 330,
			grafik: ( c, b, h, f ) => {
				const x = ( i ) => i * b / d.reihe.length, y = ( p ) => 6 + ( p - 1 ) / ( n - 1 ) * ( h - 12 );
				const zug = ( von, bis, farbe, dicke ) => { c.strokeStyle = farbe; c.lineWidth = dicke; c.lineJoin = 'round'; c.beginPath(); for ( let i = von; i < bis; i++ ) { const p = y( d.reihe[ i ][ 0 ] ); c[ i === von ? 'moveTo' : 'lineTo' ]( x( i ), p ); c.lineTo( x( i + 1 ), p ); } c.stroke(); };
				c.fillStyle = f.DUMPF; [ 1, n ].forEach( ( p ) => c.fillRect( 0, y( p ) - 1, b, 2 ) );
				if ( m < ENDE ) zug( m - 1, ENDE, f.MATT, 8 );
				zug( 0, m, f.GRUEN, 14 );
			},
		} );
	} );
} )();
