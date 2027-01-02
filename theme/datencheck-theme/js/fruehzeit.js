/* Seite „Die ersten 50 Jahre“: einen Turm antippen und die Tabelle dazu sehen. Die Wahl steht nur in der Adresse, gespeichert wird nichts. */
( () => {
	const main = document.querySelector( '[data-frueh]' ), band = main?.querySelector( '.frueh__band' );
	if ( ! band ) return;
	const wege = [ ...band.querySelectorAll( 'a[data-jahr]' ) ], jahre = wege.map( ( a ) => +a.dataset.jahr ), tasten = main.querySelectorAll( '[data-weiter]' ), status = main.querySelector( '.frueh__status' );
	const blatt = ( j ) => main.querySelector( `#s-${ j }` ), sanft = matchMedia( '(prefers-reduced-motion: no-preference)' );
	let jahr = +main.querySelector( '.frueh__jahr.ist-da' ).id.slice( 2 );

	/* Nur das Band rollt, nie die ganze Seite. */
	const rolle = ( weich ) => {
		const a = wege[ jahre.indexOf( jahr ) ].getBoundingClientRect(), b = band.getBoundingClientRect();
		band.scrollTo( { left: band.scrollLeft + a.left - b.left - ( b.width - a.width ) / 2, behavior: weich && sanft.matches ? 'smooth' : 'auto' } );
	};
	const zeige = ( j, weich ) => {
		jahr = j;
		main.querySelectorAll( '.frueh__jahr' ).forEach( ( b ) => b.classList.toggle( 'ist-da', b.id === `s-${ j }` ) );
		wege.forEach( ( a, i ) => jahre[ i ] === j ? a.setAttribute( 'aria-current', 'true' ) : a.removeAttribute( 'aria-current' ) );
		tasten.forEach( ( k ) => k.setAttribute( 'aria-disabled', jahre[ jahre.indexOf( j ) + +k.dataset.weiter ] === undefined ) );
		rolle( weich );
	};
	const wer = () => `${ wege[ jahre.indexOf( jahr ) ].textContent.replace( /[\s\u00a0\u2060]+/g, ' ' ).trim() }`, kopf = () => blatt( jahr ).querySelector( 'h2' ).textContent.replace( /\u2060/g, '' ).trim();
	const sage = ( text, leise ) => { const s = document.createElement( 'span' ); s.textContent = text; if ( leise ) s.className = 'screen-reader-text'; status.replaceChildren( s ); };
	const waehle = ( j ) => {
		zeige( j, true );
		history.replaceState( { eigen: 1 }, '', `#s-${ j }` );
		sage( `${ wer() }. ${ kopf() }`, true );
	};
	const link = () => `${ location.origin }${ location.pathname }${ location.search }#s-${ jahr }`;
	const ausAdresse = () => {
		const j = +( /^#s-(\d{4})$/.exec( location.hash )?.[ 1 ] ?? 0 );
		if ( jahre.includes( j ) ) zeige( j );
		return jahre.includes( j );
	};

	band.addEventListener( 'click', ( e ) => {
		const a = e.target.closest( 'a[data-jahr]' );
		if ( ! a || e.ctrlKey || e.metaKey || e.shiftKey ) return;
		e.preventDefault();
		waehle( +a.dataset.jahr );
	} );
	main.addEventListener( 'click', ( e ) => {
		const k = e.target.closest( 'button' );
		if ( ! k ) return;
		if ( k.dataset.weiter ) { const j = jahre[ jahre.indexOf( jahr ) + +k.dataset.weiter ]; if ( j ) waehle( j ); }
		else if ( 'link' in k.dataset ) ( navigator.clipboard?.writeText( link() ) ?? Promise.reject() ).then( () => sage( 'Der Link ist kopiert.' ), () => sage( link() ) );
		else if ( 'bild' in k.dataset ) teile();
	} );
	addEventListener( 'hashchange', () => { if ( ausAdresse() ) blatt( jahr ).scrollIntoView( { block: 'nearest' } ); } );

	const teile = async () => {
		const a = wege[ jahre.indexOf( jahr ) ], name = a.querySelector( 'span' ).textContent.replace( /\u2060/g, '' ), zeilen = [ ...blatt( jahr ).querySelectorAll( 'tbody tr' ) ], platz = 1 + zeilen.findIndex( ( z ) => z.classList.contains( 'ist-gladbach' ) );
		const ging = await window.dctBild?.( {
			ueber: `Gladbach ${ name }`, zahl: `Platz ${ platz }`, satz: kopf(), text: `Gladbach ${ name }: Platz ${ platz } von ${ zeilen.length }. ${ kopf() }`, url: link(), datei: `gladbach-${ jahr }`, grafikHoehe: 560,
			alt: `Jede bekannte Tabelle von Gladbach von 1909 bis 1936 als Säule, der eigene Platz in Grün. Markiert ist ${ name }.`,
			grafik: ( c, b, h, f ) => {
				const w = b / wege.length, z = h / 14;
				wege.forEach( ( t, i ) => {
					const turm = t.querySelector( '.frueh__turm' ), n = +turm.style.getPropertyValue( '--n' ), hier = jahre[ i ] === jahr;
					for ( let k = 0; k < n; k++ ) { c.fillStyle = hier ? f.MATT : '#34463d'; c.fillRect( i * w + 2, k * z, w - 4, z - 3 ); }
					const p = +turm.querySelector( 'b' ).style.getPropertyValue( '--p' );
					c.fillStyle = hier ? f.GRUEN : '#2f7d55';
					c.fillRect( i * w + 2, p * z, w - 4, z - 3 );
				} );
			},
		} );
		if ( ! ging ) sage( 'Das Bild ließ sich in deinem Browser nicht erstellen. Der Link funktioniert.' );
	};

	main.classList.add( 'ist-bereit' );
	if ( ! ausAdresse() ) zeige( jahr );
} )();
