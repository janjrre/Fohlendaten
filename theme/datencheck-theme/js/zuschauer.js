/* Seite „Volle Hütte“: Saison einstellen, das Stadion füllt sich. Die Wahl steht nur in der Adresse, gespeichert wird nichts. */
( () => {
	const kopf = document.querySelector( '[data-huette]' ), main = kopf?.parentElement;
	if ( ! kopf ) return;
	const d = JSON.parse( kopf.querySelector( 'script' ).textContent ), $ = ( s ) => kopf.querySelector( s ), $$ = ( s ) => [ ...kopf.querySelectorAll( s ) ];
	const regler = $( 'input[type="range"]' ), feld = $( '.huette__feld' ), status = $( '[role="status"]' ), spielen = $( '[data-spielen]' ), saeulen = $$( '.huette__saeulen path' ), letzte = d.saisons.length - 1;
	const stadien = $$( '.huette__stadion figure' ).map( ( figur, i ) => ( { figur, pfad: figur.querySelector( '.huette__voll' ), stueck: d.plaetze[ i ].reduce( ( l, w, k, p ) => { if ( k % 2 ) l.push( `M${ p[ k - 1 ] } ${ w }h0` ); return l; }, [] ) } ) );
	const ruhig = matchMedia( '(prefers-reduced-motion: reduce)' ), tsd = ( n ) => String( n ).replace( /\B(?=(\d{3})+$)/g, '.' );
	const wahl = { i: +regler.value, was: 'n' };
	let hell = 0, bild = 0, takt = 0;

	const saison = () => d.saisons[ wahl.i ], park = () => +( saison().j >= d.park ), zahl = () => wahl.was === 'n' ? saison().n : saison()[ wahl.was ][ 0 ];
	const punkte = ( n ) => n ? Math.max( 1, Math.round( n / 100 ) ) : 0, text = ( html ) => { const e = document.createElement( 'p' ); e.innerHTML = html; return e.textContent; };
	const was = () => wahl.was === 'n' ? 'Zuschauer im Schnitt' : `Zuschauer ${ saison()[ wahl.was ][ 1 ] }`;

	/* Die Ränge füllen und leeren sich in einer Drittelsekunde, beim Umzug und ohne Bewegung sofort. */
	const fuelle = ( sofort ) => {
		const s = stadien[ park() ], ziel = Math.min( s.stueck.length, punkte( zahl() ) ), von = hell, los = performance.now();
		cancelAnimationFrame( bild );
		const male = ( n ) => { hell = n; s.pfad.setAttribute( 'd', s.stueck.slice( 0, n ).join( '' ) ); };
		if ( sofort || ruhig.matches ) return male( ziel );
		const schritt = ( t ) => { const a = Math.max( 0, Math.min( 1, ( t - los ) / 330 ) ); male( Math.round( von + ( ziel - von ) * ( 1 - ( 1 - a ) ** 2 ) ) ); if ( a < 1 ) bild = requestAnimationFrame( schritt ); };
		bild = requestAnimationFrame( schritt );
	};
	const zeige = ( sofort ) => {
		const x = saison(), umzug = stadien[ park() ].figur.hidden;
		if ( wahl.was !== 'n' && ! x[ wahl.was ] ) wahl.was = 'n';
		stadien.forEach( ( s, i ) => { s.figur.hidden = i !== park(); } );
		$( '[data-zeigt="t"]' ).textContent = x.t;
		$( '[data-zeigt="n"]' ).textContent = tsd( zahl() );
		$( '[data-zeigt="was"]' ).innerHTML = was();
		$( '[data-zeigt="s"]' ).textContent = x.s;
		$$( '[data-was]' ).forEach( ( k ) => { k.setAttribute( 'aria-pressed', k.dataset.was === wahl.was ); k.disabled = k.dataset.was !== 'n' && ! x.v; } );
		$$( '[data-schritt]' ).forEach( ( k ) => k.setAttribute( 'aria-disabled', +k.dataset.schritt < 0 ? ! wahl.i : wahl.i === letzte ) );
		saeulen.forEach( ( s, i ) => s.classList.toggle( 'ist-da', i === wahl.i ) );
		feld.style.setProperty( '--i', wahl.i );
		regler.value = wahl.i;
		regler.setAttribute( 'aria-valuetext', `${ x.t }: im Schnitt ${ tsd( x.n ) } Zuschauer` );
		fuelle( sofort || umzug );
	};

	const link = () => `${ location.origin }${ location.pathname }${ location.search }#${ saison().j }`;
	/* Erst merken und ansagen, wenn Ruhe ist: Safari lässt nur 100 Adresswechsel in 30 Sekunden zu. */
	let merker = 0;
	const setze = ( neu, sagen = true ) => {
		Object.assign( wahl, neu );
		zeige();
		clearTimeout( merker );
		status.textContent = '';
		merker = setTimeout( () => {
			history.replaceState( { eigen: 1 }, '', `#${ saison().j }` );
			if ( sagen ) { const s = document.createElement( 'span' ); s.className = 'screen-reader-text'; s.textContent = `${ saison().t }: ${ tsd( zahl() ) } ${ text( was() ) }. ${ saison().s }`; status.replaceChildren( s ); }
		}, 400 );
	};
	const ausAdresse = () => {
		const i = d.saisons.findIndex( ( x ) => `#${ x.j }` === location.hash );
		if ( i < 0 ) return false;
		halt();
		Object.assign( wahl, { i, was: 'n' } );
		zeige( true );
		return true;
	};
	const halt = () => { clearInterval( takt ); takt = 0; spielen.textContent = 'Alle Saisons abspielen'; };

	regler.addEventListener( 'input', () => { halt(); setze( { i: +regler.value }, false ); } );
	kopf.addEventListener( 'click', ( e ) => {
		const k = e.target.closest( 'button' );
		if ( ! k ) return;
		const t = k.dataset;
		if ( 'spielen' in t ) {
			if ( takt ) return halt();
			if ( wahl.i === letzte ) setze( { i: 0, was: 'n' }, false ); else wahl.was = 'n';
			takt = setInterval( () => { if ( wahl.i >= letzte ) return halt(); setze( { i: wahl.i + 1 }, wahl.i + 1 === letzte ); if ( wahl.i === letzte ) halt(); }, 380 );
			spielen.textContent = 'Anhalten';
			return;
		}
		if ( t.schritt ) { halt(); setze( { i: Math.max( 0, Math.min( letzte, wahl.i + +t.schritt ) ) } ); }
		else if ( t.was ) { halt(); setze( { was: t.was } ); }
		else if ( 'link' in t ) ( navigator.clipboard?.writeText( link() ) ?? Promise.reject() ).then( () => { status.textContent = 'Der Link ist kopiert.'; }, () => { status.textContent = link(); } );
		else if ( 'bild' in t ) teile();
	} );
	addEventListener( 'hashchange', ausAdresse );

	const teile = async () => {
		halt();
		const x = saison(), satz = `${ text( was() ) }, Saison ${ x.t }`;
		const ging = await window.dctBild?.( {
			ueber: park() ? 'Borussia-Park' : 'Bökelberg', zahl: tsd( zahl() ), satz, text: `${ tsd( zahl() ) } ${ satz }. ${ x.s }`, url: link(), datei: `zuschauer-${ x.j }`, grafikHoehe: 620,
			alt: `Das Stadion von oben, ein Punkt für 100 Zuschauer: ${ tsd( zahl() ) } ${ satz }.`,
			grafik: ( c, b, h, f ) => {
				const m = Math.min( b / 364, h / 308 ), p = d.plaetze[ park() ], n = punkte( zahl() );
				c.save(); c.translate( b / 2, h / 2 ); c.scale( m, m );
				c.fillStyle = '#0b5a31'; c.fillRect( -78, -50, 156, 100 );
				c.strokeStyle = 'rgba(255,255,255,.55)'; c.lineWidth = 1.2; c.beginPath(); c.moveTo( 0, -50 ); c.lineTo( 0, 50 ); c.moveTo( 13, 0 ); c.arc( 0, 0, 13, 0, 7 ); c.stroke(); c.strokeRect( -78, -28, 22, 56 ); c.strokeRect( 56, -28, 22, 56 );
				for ( let i = p.length / 2 - 1; i >= 0; i-- ) { c.fillStyle = i < n ? f.WEISS : '#2a3a32'; c.beginPath(); c.arc( p[ 2 * i ], p[ 2 * i + 1 ], 4.1, 0, 7 ); c.fill(); }
				c.restore();
			},
		} );
		if ( ! ging ) status.textContent = 'Das Bild ließ sich in deinem Browser nicht erstellen. Der Link funktioniert.';
	};

	if ( ! ausAdresse() ) zeige( true );
	main.classList.add( 'ist-bereit' );
} )();
