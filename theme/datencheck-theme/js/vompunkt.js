/* „Vom Punkt“: Jeder Elfmeter ist ein Ball. Ein Tipp auf einen Ball zeigt ihn und alle anderen desselben Schützen. Gespeichert wird nichts, die Auswahl steht nur in der Adresse. */
( () => {
	const main = document.querySelector( '.vompunkt' ), tor = main?.querySelector( '.vompunkt__tor' ), zeilen = [ ...( main?.querySelectorAll( '[data-elfmeter] tbody tr' ) || [] ) ].reverse();
	if ( ! tor || ! zeilen.length ) return;
	const $ = ( s ) => main.querySelector( s ), auswahl = $( '[data-schuetze]' ), knoepfe = [ ...main.querySelectorAll( '[data-schritt]' ) ], reihen = +tor.dataset.reihen, kreis = $( '.vompunkt__da' );
	const leute = new Map( [ ...auswahl.options ].map( ( o ) => [ o.value, o ] ) );

	/* Wo die Bälle liegen, rechnet die Seite genauso: drin von unten nach oben, Spalte für Spalte, die verschossenen über der Latte. */
	const oben = {};
	let drin = 0;
	const baelle = zeilen.map( ( z ) => {
		const fehl = 'fehl' in z.dataset, spalte = Math.floor( drin / reihen ), x = 10 * spalte + 5;
		if ( fehl ) oben[ spalte ] = ( oben[ spalte ] || 0 ) + 1;
		const y = fehl ? -2 - 10 * oben[ spalte ] : 10 * ( reihen - drin % reihen ) - 5;
		if ( ! fehl ) drin++;
		return { wer: z.dataset.w, fehl, x, y, z };
	} );
	const von = ( wer ) => baelle.filter( ( b ) => b.wer === wer );
	const pfad = ( b ) => ( b.fehl ? `M${ b.x - 3.4 } ${ b.y }a3.4 3.4 0 1 0 6.8 0a3.4 3.4 0 1 0 -6.8 0` : `M${ b.x } ${ b.y }h0` );
	const ansage = $( '[data-ansage]' );
	let da = null, gleich = 0;

	const zeige = ( b, merken = true ) => {
		if ( ! b ) return;
		const o = leute.get( b.wer ), seine = von( b.wer ), nr = seine.indexOf( b ), neu = da?.wer !== b.wer, n = seine.filter( ( s ) => ! s.fehl ).length, v = seine.length - n, td = [ ...b.z.cells ];
		da = b;
		if ( neu ) {
			const name = $( '[data-name]' ), gesicht = $( '[data-gesicht]' );
			if ( o.dataset.url ) { const a = document.createElement( 'a' ); a.href = o.dataset.url; a.textContent = o.dataset.name; name.replaceChildren( a ); } else name.textContent = o.dataset.name;
			gesicht.replaceChildren();
			if ( o.dataset.bild ) { const f = new Image( 160, 160 ); f.alt = ''; f.className = 'gesicht'; f.src = o.dataset.bild; gesicht.append( f ); }
			$( '[data-zahl]' ).textContent = n;
			$( '[data-fehl]' ).textContent = v ? `, ${ v } verschossen` : '';
			$( '[data-legende]' ).textContent = `von ${ o.dataset.nach }`;
			tor.querySelector( '.vompunkt__drin.ist-wahl' ).setAttribute( 'd', seine.filter( ( s ) => ! s.fehl ).map( pfad ).join( '' ) );
			tor.querySelector( '.vompunkt__fehl.ist-wahl' ).setAttribute( 'd', seine.filter( ( s ) => s.fehl ).map( pfad ).join( '' ) );
			auswahl.value = b.wer;
			main.querySelectorAll( '.vompunkt__liste li' ).forEach( ( li ) => li.classList.toggle( 'ist-wahl', li.dataset.wer === b.wer ) );
		}
		kreis.setAttribute( 'cx', b.x );
		kreis.setAttribute( 'cy', b.y );
		kreis.classList.toggle( 'ist-fehl', b.fehl );
		$( '[data-tag]' ).textContent = td[ 0 ].textContent;
		$( '[data-min]' ).textContent = td[ 2 ].textContent;
		$( '[data-was]' ).textContent = td[ 3 ].textContent;
		$( '[data-spiel]' ).replaceChildren( ...[ ...td[ 4 ].childNodes ].map( ( k ) => k.cloneNode( true ) ) );
		$( '[data-stelle]' ).textContent = `${ nr + 1 }. von ${ seine.length }`;
		/* Am Rand nicht disabled: Ein gesperrter Knopf verliert den Fokus. */
		knoepfe.forEach( ( k ) => k.setAttribute( 'aria-disabled', String( ! seine[ nr + +k.dataset.schritt ] ) ) );
		if ( ! merken ) return;
		history.replaceState( history.state, '', `#${ b.wer }${ nr ? `-${ nr + 1 }` : '' }` );
		clearTimeout( gleich );
		gleich = setTimeout( () => { ansage.textContent = `${ neu ? `${ o.dataset.name }, ${ n } verwandelt${ v ? `, ${ v } verschossen` : '' }. ` : '' }${ nr + 1 }. von ${ seine.length }: ${ td[ 2 ].textContent } Minute, ${ td[ 3 ].textContent }, ${ td[ 4 ].textContent }, ${ td[ 0 ].textContent }.`; }, 400 );
	};
	const ausAdresse = () => {
		const [ , wer, nr ] = decodeURIComponent( location.hash ).match( /^#(.+?)(?:-(\d+))?$/ ) || [];
		if ( leute.has( wer ) ) zeige( von( wer )[ ( nr || 1 ) - 1 ] || von( wer )[ 0 ], false );
	};

	/* Der nächste Ball zum Finger. Ziehen geht auch, senkrecht wischen scrollt weiter die Seite. */
	const treffer = ( e ) => {
		const r = tor.getBoundingClientRect(), [ vx, vy, vb ] = tor.getAttribute( 'viewBox' ).split( ' ' ).map( Number ), k = vb / r.width, x = vx + ( e.clientX - r.left ) * k, y = vy + ( e.clientY - r.top ) * k;
		return baelle.reduce( ( a, b ) => { const w = ( b.x - x ) ** 2 + ( b.y - y ) ** 2; return w < a[ 0 ] ? [ w, b ] : a; }, [ 24 ** 2, null ] )[ 1 ];
	};
	let zieht = false;
	tor.addEventListener( 'pointerdown', ( e ) => { zieht = e.button === 0; } );
	tor.addEventListener( 'pointermove', ( e ) => { if ( ! zieht ) return; const b = treffer( e ); if ( b && b !== da ) zeige( b ); } );
	tor.addEventListener( 'click', ( e ) => zeige( treffer( e ) ) );
	[ 'pointerup', 'pointercancel' ].forEach( ( n ) => addEventListener( n, () => { zieht = false; } ) );

	auswahl.addEventListener( 'change', () => zeige( von( auswahl.value )[ 0 ] ) );
	knoepfe.forEach( ( k ) => k.addEventListener( 'click', () => { const s = von( da.wer ); zeige( s[ s.indexOf( da ) + +k.dataset.schritt ] ); } ) );
	addEventListener( 'hashchange', ausAdresse );

	const anfang = baelle.find( ( b ) => b.x === +kreis.getAttribute( 'cx' ) && b.y === +kreis.getAttribute( 'cy' ) );
	zeige( anfang || baelle[ 0 ], false );
	ausAdresse();

	const knopf = $( 'button[data-bild]' );
	if ( ! window.dctBild ) return;
	knopf.addEventListener( 'click', () => {
		const o = leute.get( da.wer ), seine = von( da.wer ), n = seine.filter( ( s ) => ! s.fehl ).length, v = seine.length - n;
		window.dctBild( {
			ueber: o.dataset.name, zahl: String( n ), satz: `Elfmeter für Gladbach verwandelt${ v ? `, ${ v } verschossen` : '' }`, datei: `gladbach-elfmeter-${ da.wer }`,
			text: `${ o.dataset.name } hat für Gladbach ${ n } Elfmeter verwandelt${ v ? ` und ${ v } verschossen` : '' }.`,
			grafikHoehe: 420,
			grafik: ( c, b, h, f ) => {
				const [ vx, vy, vb, vh ] = tor.getAttribute( 'viewBox' ).split( ' ' ).map( Number ), k = Math.min( b / vb, h / vh );
				c.save();
				c.translate( 0, h - vh * k );
				c.scale( k, k );
				c.translate( -vx, -vy );
				baelle.forEach( ( s ) => {
					c.beginPath();
					c.arc( s.x, s.y, s.fehl ? 3.4 : 3.9, 0, 7 );
					c.fillStyle = c.strokeStyle = s.wer === da.wer ? f.GRUEN : '#3d4f45';
					if ( s.fehl ) { c.lineWidth = 1.1; c.stroke(); } else c.fill();
				} );
				c.strokeStyle = '#fff';
				c.lineWidth = 5;
				c.beginPath();
				c.moveTo( -2.5, 10 * reihen );
				c.lineTo( -2.5, -2.5 );
				c.lineTo( 30 * reihen + 2.5, -2.5 );
				c.lineTo( 30 * reihen + 2.5, 10 * reihen );
				c.stroke();
				c.restore();
			},
		} );
	} );
} )();
