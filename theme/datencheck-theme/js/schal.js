/* „Der Saisonschal“: andere Saison aufhängen, ohne die Seite neu zu laden, dazu das Bild zum Teilen und der Hintergrund fürs Handy. Gespeichert wird nichts. */
( () => {
	const buehne = document.querySelector( '.strick__buehne' );
	if ( ! buehne ) return;
	const $ = ( s ) => buehne.querySelector( s ), wahl = $( 'select' ), knoepfe = [ ...buehne.querySelectorAll( '[data-schritt]' ) ], ansage = $( '[data-ansage]' ), start = wahl.value;
	const raender = () => knoepfe.forEach( ( k ) => { const n = wahl.selectedIndex - +k.dataset.schritt; k.setAttribute( 'aria-disabled', String( n < 0 || n > wahl.options.length - 1 ) ); } );
	const da = new Map();
	let laeuft = 0;
	const hole = ( url ) => {
		if ( ! da.has( url ) ) da.set( url, fetch( url, { credentials: 'same-origin' } ).then( ( a ) => { if ( ! a.ok ) throw new Error( a.status ); return a.text(); } ).then( ( t ) => new DOMParser().parseFromString( t, 'text/html' ) ) );
		return da.get( url );
	};

	/* Holt die Seite der anderen Saison und tauscht nur, was sich unterscheidet. Klappt das nicht, geht es ganz normal dorthin. */
	const zeige = async ( url, merken = true ) => {
		const nr = ++laeuft, warte = setTimeout( () => buehne.classList.add( 'ist-unterwegs' ), 250 );
		wahl.value = url;
		raender();
		try {
			const neu = await hole( url ), b = neu.querySelector( '.strick__buehne' );
			if ( nr !== laeuft ) return;
			document.querySelectorAll( '[data-neu]' ).forEach( ( e ) => e.replaceChildren( ...[ ...neu.querySelector( `[data-neu="${ e.dataset.neu }"]` ).childNodes ].map( ( k ) => document.importNode( k, true ) ) ) );
			Object.assign( buehne.dataset, { name: b.dataset.name, bilanz: b.dataset.bilanz } );
			document.title = neu.title;
			const fest = document.querySelector( 'link[rel="canonical"]' ), fest_neu = neu.querySelector( 'link[rel="canonical"]' );
			if ( fest && fest_neu ) fest.href = fest_neu.href;
			document.querySelectorAll( '[data-schal]' ).forEach( ( a ) => a.closest( '.strick__wand' ) && ( a.href === url ? a.setAttribute( 'aria-current', 'true' ) : a.removeAttribute( 'aria-current' ) ) );
			buehne.classList.remove( 'ist-neu' );
			void buehne.offsetWidth;
			buehne.classList.add( 'ist-neu' );
			ansage.textContent = `Saison ${ b.dataset.name }: ${ b.dataset.bilanz }`;
			if ( merken ) history.pushState( { schal: url }, '', url );
		} catch ( e ) {
			if ( nr === laeuft ) location.href = url;
		} finally {
			clearTimeout( warte );
			if ( nr === laeuft ) buehne.classList.remove( 'ist-unterwegs' );
		}
	};
	wahl.addEventListener( 'change', () => zeige( wahl.value ) );
	knoepfe.forEach( ( k ) => k.addEventListener( 'click', () => {
		if ( k.getAttribute( 'aria-disabled' ) === 'true' ) return;
		zeige( wahl.options[ wahl.selectedIndex - +k.dataset.schritt ].value );
	} ) );
	document.querySelector( '.strick' ).addEventListener( 'click', ( e ) => {
		const a = e.target.closest( 'a[data-schal]' );
		if ( ! a || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey ) return;
		e.preventDefault();
		zeige( a.href ).then( () => {
			buehne.scrollIntoView( { behavior: matchMedia( '(prefers-reduced-motion:reduce)' ).matches ? 'auto' : 'smooth' } );
			const h = $( 'h2' );
			h.tabIndex = -1;
			h.focus( { preventScroll: true } );
		} );
	} );
	/* Zurück im Browser: Auf der Seite ohne Jahr hängt wieder der Schal vom Anfang. */
	addEventListener( 'popstate', ( e ) => { const url = e.state?.schal || start; if ( url !== wahl.value ) zeige( url, false ); } );
	raender();

	document.querySelector( '.strick [data-drucken]' ).addEventListener( 'click', () => print() );

	/* ---------- Bilder ---------- */
	const spiele = () => [ ...buehne.querySelectorAll( '.strick__schal li' ) ].map( ( l ) => ( { art: l.className.slice( -1 ), erg: l.querySelector( 'b' ).textContent, wer: l.querySelector( 'a, span' ).textContent.replace( /[\u00ad\u2060]/g, '' ) } ) );
	const FARBE = { s: '#00803c', u: '#b7c1ba', n: '#1c2923' };
	/* Streifen mit Maschen: zwei Rippen, eine Furche. m ist die Breite einer Masche. */
	const stricke = ( c, liste, x, y, b, h, m ) => {
		const z = h / liste.length;
		c.save();
		c.beginPath(); c.rect( x, y, b, h ); c.clip();
		liste.forEach( ( s, i ) => { c.fillStyle = FARBE[ s.art ]; c.fillRect( x, y + i * z, b, z + 1 ); } );
		const hell = new Path2D(), dunkel = new Path2D(), hoch = m * .92;
		for ( let sx = x; sx < x + b; sx += 3.2 * m ) {
			c.fillStyle = 'rgba(0,0,0,.2)'; c.fillRect( sx + 2 * m, y, 1.2 * m, h );
			for ( let sy = y - hoch; sy < y + h; sy += hoch ) {
				for ( const k of [ sx, sx + m ] ) {
					hell.moveTo( k, sy ); hell.lineTo( k + m * .49, sy + hoch * .5 ); hell.lineTo( k + m * .49, sy + hoch * .92 ); hell.lineTo( k, sy + hoch * .42 ); hell.closePath();
					hell.moveTo( k + m * .98, sy ); hell.lineTo( k + m * .49, sy + hoch * .5 ); hell.lineTo( k + m * .49, sy + hoch * .92 ); hell.lineTo( k + m * .98, sy + hoch * .42 ); hell.closePath();
					dunkel.moveTo( k, sy + hoch * .42 ); dunkel.lineTo( k + m * .49, sy + hoch * .92 ); dunkel.lineTo( k + m * .98, sy + hoch * .42 ); dunkel.lineTo( k + m * .98, sy + hoch * .54 ); dunkel.lineTo( k + m * .49, sy + hoch * 1.04 ); dunkel.lineTo( k, sy + hoch * .54 ); dunkel.closePath();
				}
			}
		}
		c.fillStyle = 'rgba(255,255,255,.15)'; c.fill( hell );
		c.fillStyle = 'rgba(0,0,0,.24)'; c.fill( dunkel );
		c.restore();
	};
	const fransen = ( c, x, y, b, h ) => { c.fillStyle = FARBE.s; for ( let i = 0, k = x; k < x + b - 5; i++, k += 14 ) c.fillRect( k, y, 9, h * ( .82 + .18 * Math.sin( i * 2.3 ) ) ); };
	const teilen = $( '[data-bild]' ), grund = $( '[data-hintergrund]' );
	teilen.hidden = grund.hidden = ! window.dctBild;
	const kurz = () => buehne.dataset.name.replace( '/', '-' );
	teilen.addEventListener( 'click', () => {
		const liste = spiele(), { name, bilanz } = buehne.dataset;
		window.dctBild( {
			ueber: bilanz, zahl: '', satz: `Gladbachs Saison ${ name } als Schal`, datei: `gladbach-saisonschal-${ kurz() }`,
			text: `Gladbachs Saison ${ name } als Schal: ${ bilanz }.`, alt: `Gladbachs Saison ${ name } als gestrickter Schal: ${ bilanz }`,
			grafik: ( c, b, h, f ) => {
				const breit = 400, oben = 34, z = Math.min( ( h - 2 * oben - 10 ) / liste.length, 44 ), hoch = z * liste.length;
				c.save(); c.translate( 0, oben ); c.scale( 1, -1 ); fransen( c, 0, -4, breit, oben ); c.restore();
				fransen( c, 0, oben + hoch - 4, breit, oben );
				stricke( c, liste, 0, oben, breit, hoch, 13 );
				const g = Math.min( z * .86, 27 );
				liste.forEach( ( s, i ) => {
					const y = oben + ( i + .5 ) * z + g * .35;
					c.textAlign = 'right'; c.fillStyle = f.WEISS; c.font = `900 ${ g * 1.1 }px Sofia`; c.fillText( s.erg, breit + 80, y );
					c.textAlign = 'left'; c.fillStyle = s.art === 's' ? f.GRUEN : f.MATT; c.font = `600 ${ g }px Instrument`; c.fillText( s.wer, breit + 98, y );
				} );
			},
		} );
	} );
	grund.addEventListener( 'click', () => {
		const liste = spiele(), { name } = buehne.dataset;
		window.dctBild( { ueber: '', zahl: '', satz: '', ganz: [ 1290, 2796 ], datei: `gladbach-hintergrund-${ kurz() }`, text: `Gladbachs Saison ${ name } als Hintergrund fürs Handy.`, alt: `Handy-Hintergrund: Gladbachs Saison ${ name } als gestrickter Schal`, grafik: ( c, b, h ) => stricke( c, liste, 0, 0, b, h, 32 ) } );
	} );
} )();
