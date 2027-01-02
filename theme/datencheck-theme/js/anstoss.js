/* Seite „Samstag, halb vier“: ein Feld im Stundenplan antippen und sehen, was dort herauskam. Die Wahl steht nur in der Adresse, gespeichert wird nichts. */
( () => {
	const kopf = document.querySelector( '[data-stundenplan]' ), main = kopf?.parentElement;
	if ( ! kopf ) return;
	const d = JSON.parse( kopf.querySelector( 'script' ).textContent ), $ = ( s ) => kopf.querySelector( s ), $$ = ( s ) => [ ...kopf.querySelectorAll( s ) ];
	const felder = $$( '[data-feld]' ), tafel = $( '.stundenplan__tafel' ), status = $( '[role="status"]' ), mehr = $( '[data-mehr]' ), bald = $( '[data-bald]' ), liste = $( '.stundenplan__liste' ), FARBEN = [ 'ist-s', 'ist-u', 'ist-n' ], WENIG = 5, WEITER = 25;
	let hier = $( '[data-feld][aria-pressed="true"]' ).dataset.feld, wieviele = WENIG;

	const feld = () => d.felder[ hier ], punkte = ( b ) => ( ( 3 * b[ 0 ] + b[ 1 ] ) / ( b[ 0 ] + b[ 1 ] + b[ 2 ] ) ).toFixed( 2 ).replace( '.', ',' );
	const zeile = ( [ wir, die, wer, wann, pfad ] ) => {
		const li = document.createElement( 'li' ), b = document.createElement( 'b' ), a = document.createElement( pfad ? 'a' : 'span' ), s = document.createElement( 'span' );
		li.className = FARBEN[ 1 - Math.sign( wir - die ) ];
		b.textContent = `${ wir }:${ die }`;
		a.textContent = wer;
		if ( pfad ) a.href = d.adresse + pfad;
		s.textContent = wann;
		li.append( b, ' ', a, ' ', s );
		return li;
	};
	const reihe = () => {
		const s = feld().spiele;
		liste.replaceChildren( ...s.slice( 0, wieviele ).map( zeile ) );
		mehr.hidden = s.length <= WENIG;
		const noch = s.length - wieviele;
		mehr.textContent = noch <= 0 ? 'Weniger zeigen' : noch > WEITER ? `${ WEITER } weitere zeigen` : `Alle ${ s.length } zeigen`;
	};
	const zeige = () => {
		const f = feld();
		for ( const t of [ 'titel', 'uhr', 'satz' ] ) $( `[data-zeigt="${ t }"]` ).textContent = f[ t ];
		$$( '.stundenplan__bilanz li' ).forEach( ( li, i ) => { li.style.setProperty( '--w', f.b[ i ] ); li.classList.toggle( 'ist-leer', ! f.b[ i ] ); li.querySelector( 'b' ).textContent = f.b[ i ]; } );
		felder.forEach( ( k ) => k.setAttribute( 'aria-pressed', k.dataset.feld === hier ) );
		/* Die Uhr dreht sich auf die Zeit der Zeile. Dort stehen die Zeiger schon richtig. */
		const von = $( `[data-feld="${ hier }"]` ).parentElement.querySelectorAll( '.stundenplan__uhr path[style]' );
		tafel.querySelectorAll( '.stundenplan__uhr path[style]' ).forEach( ( p, i ) => { p.style.transform = von[ i ].style.transform; } );
		if ( bald ) bald.hidden = bald.dataset.bald !== hier;
		reihe();
	};
	const link = () => `${ location.origin }${ location.pathname }${ location.search }#${ hier }`;
	const setze = ( neu ) => {
		hier = neu;
		wieviele = WENIG;
		zeige();
		history.replaceState( { eigen: 1 }, '', `#${ hier }` );
		const s = document.createElement( 'span' );
		s.className = 'screen-reader-text';
		s.textContent = `${ feld().titel }: ${ feld().b[ 0 ] } gewonnen, ${ feld().b[ 1 ] } unentschieden, ${ feld().b[ 2 ] } verloren. ${ feld().satz }`;
		status.replaceChildren( s );
		/* Auf dem Handy steht die Tafel unter dem Plan. Ist von ihr zu wenig zu sehen, rückt sie ins Bild. */
		const r = tafel.getBoundingClientRect();
		if ( r.top > innerHeight - 260 ) tafel.scrollIntoView( { behavior: matchMedia( '(prefers-reduced-motion: reduce)' ).matches ? 'auto' : 'smooth', block: r.height > innerHeight - 120 ? 'start' : 'end' } );
	};
	const ausAdresse = () => {
		const f = location.hash.slice( 1 );
		if ( ! felder.some( ( k ) => k.dataset.feld === f ) ) return false;
		hier = f;
		wieviele = WENIG;
		zeige();
		return true;
	};

	kopf.addEventListener( 'click', ( e ) => {
		const k = e.target.closest( 'button' ), t = k?.dataset;
		if ( ! k ) return;
		if ( t.feld ) setze( t.feld );
		else if ( 'mehr' in t ) {
			const bisher = wieviele;
			wieviele = bisher >= feld().spiele.length ? WENIG : bisher + WEITER;
			reihe();
			if ( wieviele > bisher ) liste.children[ bisher ]?.querySelector( 'a' )?.focus( { preventScroll: true } );
			else if ( liste.getBoundingClientRect().top < 0 ) tafel.scrollIntoView();
		} else if ( 'link' in t ) ( navigator.clipboard?.writeText( link() ) ?? Promise.reject() ).then( () => { status.textContent = 'Der Link ist kopiert.'; }, () => { status.textContent = link(); } );
		else if ( 'bild' in t ) teile();
	} );
	addEventListener( 'hashchange', ausAdresse );

	const TAGE = [ [ 'woche', 12 ], [ 'freitag', 12 ], [ 'samstag', 18 ], [ 'sonntag', 12 ] ], LUFT = 14;
	const zeichne = ( c, b, h, farben ) => {
		const zeilen = [ ...new Set( felder.map( ( k ) => k.dataset.feld.replace( /^[a-z]+-/, '' ) ) ) ], z = ( b - 3 * LUFT ) / 54;
		const spiele = ( t, r ) => d.felder[ `${ t }-${ r }` ]?.spiele ?? [];
		const hoch = zeilen.map( ( r ) => Math.max( 2, ...TAGE.map( ( [ t, n ] ) => Math.ceil( spiele( t, r ).length / n ) ) ) );
		const q = Math.min( z, ( h - LUFT * ( zeilen.length - 1 ) ) / hoch.reduce( ( a, x ) => a + x, 0 ) );
		let y = 0, rahmen = null;
		c.fillStyle = farben.WEISS;
		c.fillRect( -12, -12, b + 24, h + 24 );
		zeilen.forEach( ( r, i ) => {
			let x = 0;
			for ( const [ t, n ] of TAGE ) {
				c.fillStyle = '#eef2ee';
				c.fillRect( x, y, n * z, hoch[ i ] * q );
				[ ...spiele( t, r ) ].reverse().forEach( ( [ wir, die ], k ) => {
					c.fillStyle = [ '#00803c', '#b7c1ba', '#0a1210' ][ 1 - Math.sign( wir - die ) ];
					c.fillRect( x + k % n * z, y + Math.floor( k / n ) * q, z * .84, q * .84 );
				} );
				if ( `${ t }-${ r }` === hier ) rahmen = [ x - 7, y - 7, n * z + 14, hoch[ i ] * q + 14 ];
				x += n * z + LUFT;
			}
			y += hoch[ i ] * q + LUFT;
		} );
		if ( rahmen ) { c.strokeStyle = '#0a1210'; c.lineWidth = 9; c.strokeRect( ...rahmen ); }
	};
	const teile = async () => {
		const f = feld(), [ s, u, n ] = f.b, [ tag, zeit ] = f.titel.split( ', ' ), satz = `${ s }\u00a0gewonnen, ${ u }\u00a0unentschieden, ${ n }\u00a0verloren`;
		const ging = await window.dctBild?.( {
			ueber: tag.startsWith( 'Unter' ) ? 'Gladbach unter der Woche' : `Gladbach am ${ tag }`, zahl: zeit, satz, text: `${ f.titel }: ${ satz }. Das sind ${ punkte( f.b ) } Punkte im Schnitt.`, url: link(), datei: `gladbach-${ hier }`, grafikHoehe: 560,
			alt: `Ein Stundenplan mit allen Anstoßzeiten von Gladbach seit 2009, jedes Kästchen ein Ligaspiel. Markiert ist ${ f.titel }: ${ satz }.`,
			grafik: zeichne,
		} );
		if ( ! ging ) status.textContent = 'Das Bild ließ sich in deinem Browser nicht erstellen. Der Link funktioniert.';
	};

	felder.forEach( ( f ) => { f.disabled = false; } );
	if ( ! ausAdresse() ) zeige();
	main.classList.add( 'ist-bereit' );
} )();
