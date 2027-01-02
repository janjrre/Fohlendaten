/* Seite „Ewige Tabelle“: einen Verein zum Vergleich wählen und die Tabelle umsortieren. Die Sätze schreibt inc/ewig.php. Die Wahl steht nur in der Adresse, gespeichert wird nichts. */
( () => {
	const seite = document.querySelector( '[data-ewig]' );
	if ( ! seite ) return;
	const d = JSON.parse( seite.querySelector( 'script' ).textContent ), $ = ( s ) => seite.querySelector( s ), $$ = ( s ) => [ ...seite.querySelectorAll( s ) ];
	const liste = $( 'select' ), status = $( '[role="status"]' ), duell = $( '[data-duell]' ), wir = $( '[data-weg="gladbach"]' );
	let wer = d.start;

	const weg = ( v ) => { let s = 0; return d.vereine[ v ][ 1 ].split( ' ' ).map( ( x ) => s += +x ); };
	const spanne = ( w ) => { const oben = Math.max( 0, ...w ), unten = Math.max( 0, - Math.min( ...w ) ); return [ oben, unten, oben + unten || 1 ]; };
	const waehle = ( v ) => {
		wer = v;
		const [ , , titel, text, url, den ] = d.vereine[ v ], w = weg( v ), [ oben, , alle ] = spanne( w );
		liste.value = v;
		$( '#e-stand' ).textContent = titel;
		$( '.ewig__text' ).textContent = text;
		$( '.ewig__saeulenfeld' ).innerHTML = `<div class="ewig__saeulen" style="--o:${ +( oben / alle ).toFixed( 4 ) }" aria-hidden="true">${ w.map( ( x ) => `<i class="${ x > 0 ? 'ist-vorn' : x ? 'ist-hinten' : 'ist-gleich' }" style="--v:${ +( Math.abs( x ) / alle ).toFixed( 4 ) }"></i>` ).join( '' ) }</div>`;
		$$( '[data-wer]' ).forEach( ( b ) => b.setAttribute( 'aria-pressed', b.dataset.wer === v ) );
		$$( '[data-weg]' ).forEach( ( p ) => p.classList.toggle( 'ist-gegner', p.dataset.weg === v ) );
		// Die gewählte Linie liegt über den grauen, Gladbach über allen.
		const linie = $( '.ist-gegner' );
		if ( linie ) wir.before( linie );
		if ( duell ) { duell.hidden = ! url; duell.href = url || '#'; duell.textContent = `Alle Spiele gegen ${ den }`; }
	};
	const raute = () => `#${ wer }`;
	const link = () => location.origin + location.pathname + location.search + raute();
	const merken = () => { status.textContent = ''; history.replaceState( { eigen: 1 }, '', raute() ); };

	liste.addEventListener( 'change', () => { waehle( liste.value ); merken(); } );
	seite.addEventListener( 'click', ( e ) => {
		const k = e.target.closest( 'button' );
		if ( ! k ) return;
		status.textContent = '';
		if ( k.dataset.wer ) { waehle( k.dataset.wer ); merken(); }
		else if ( 'link' in k.dataset ) ( navigator.clipboard?.writeText( link() ) ?? Promise.reject() ).then( () => { status.textContent = 'Der Link ist kopiert.'; }, () => { status.textContent = link(); } );
		else if ( 'bild' in k.dataset ) bild();
	} );

	const bild = async () => {
		const w = weg( wer ), v = w.at( -1 ), [ oben, , alle ] = spanne( w ), [ name, , titel ] = d.vereine[ wer ];
		const ging = await window.dctBild?.( {
			ueber: 'Ewige Tabelle der Bundesliga', zahl: v ? titel.split( ' ' )[ 0 ] : '0', satz: v ? titel.slice( titel.indexOf( ' ' ) + 1 ) : titel, text: `Gladbach in der ewigen Tabelle der Bundesliga: ${ titel }.`, url: link(), datei: `ewige-tabelle-${ wer }`, farbe: v < 0 ? '#c3cdc6' : undefined, grafikHoehe: 330,
			alt: `Gladbachs Abstand zu ${ name } in der ewigen Tabelle, Jahr für Jahr seit ${ d.von }`,
			grafik: ( c, br, h, f ) => {
				const e = ( h - 48 ) / alle, b = br / w.length, mitte = oben * e;
				w.forEach( ( x, i ) => { c.fillStyle = x > 0 ? f.GRUEN : '#7c8b83'; c.fillRect( i * b + 1, x > 0 ? mitte - x * e : mitte, b - 2, Math.max( 1, Math.abs( x ) * e ) ); } );
				c.fillStyle = f.DUMPF; c.fillRect( 0, mitte - 1, br, 2 );
				c.font = '500 26px Instrument'; c.textBaseline = 'alphabetic'; c.fillStyle = f.MATT;
				c.fillText( `${ d.von } bis heute, ${ oben ? alle > oben ? 'oben: Gladbach vorn, unten: dahinter' : 'Gladbach immer vorn' : 'Gladbach immer dahinter' }`, 0, h - 4 );
			},
		} );
		if ( ! ging ) status.textContent = 'Das Bild ließ sich in deinem Browser nicht erstellen. Der Link funktioniert.';
	};

	/* Die ganze Tabelle: nach Punkten oder nach Punkten je Spiel */
	const tafel = document.querySelector( '[data-tafel]' ), koerper = tafel.querySelector( 'tbody' ), zeilen = [ ...koerper.rows ], koepfe = [ ...tafel.querySelectorAll( 'th[scope="col"]' ) ].slice( -2 );
	koepfe.forEach( ( th, i ) => {
		const k = document.createElement( 'button' );
		k.type = 'button'; k.append( ...th.childNodes ); th.append( k );
		k.addEventListener( 'click', () => {
			const wert = ( z, s ) => +z.cells[ s ].dataset.w;
			koepfe.forEach( ( x ) => x === th ? x.setAttribute( 'aria-sort', 'descending' ) : x.removeAttribute( 'aria-sort' ) );
			zeilen.sort( ( a, b ) => wert( b, 5 + i ) - wert( a, 5 + i ) || wert( b, 5 ) - wert( a, 5 ) ).forEach( ( z, n ) => { z.cells[ 0 ].textContent = n + 1; } );
			koerper.append( ...zeilen );
		} );
	} );

	/* „#koeln“ */
	const lesen = () => {
		const v = location.hash.slice( 1 ), gibt = Object.hasOwn( d.vereine, v );
		if ( gibt ) waehle( v );
		return gibt;
	};
	if ( ! lesen() ) liste.value = wer;
	addEventListener( 'hashchange', lesen );
	document.querySelector( '.ewig' ).classList.add( 'ist-bereit' );
} )();
