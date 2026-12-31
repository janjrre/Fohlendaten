/* Alle Trainer: die Amtszeiten nach Zeit oder nach Punkten sortieren. */
( () => {
	const liste = document.querySelector( '.trainer__liste' ), leiste = document.querySelector( '.trainer__sort' ), folge = document.querySelector( '.trainer__folge' );
	if ( ! liste || ! leiste ) return;
	const zeit = [ ...liste.children ], punkte = [ ...zeit ].sort( ( a, b ) => b.dataset.punkte - a.dataset.punkte );
	leiste.hidden = false;
	leiste.addEventListener( 'click', ( e ) => {
		const k = e.target.closest( 'button' );
		if ( ! k ) return;
		leiste.querySelectorAll( 'button' ).forEach( ( b ) => b.setAttribute( 'aria-pressed', b === k ) );
		folge.textContent = k.dataset.sort === 'punkte' ? 'Der beste Schnitt steht zuerst. Wer keine zehn Ligaspiele hatte, steht hinten.' : '';
		liste.append( ...( k.dataset.sort === 'punkte' ? punkte : zeit ) );
	} );
} )();

/* Alle Linien vom selben Start: Auswahlfeld, Pfeile und Maus oder Finger im Bild heben eine hervor. */
( () => {
	const main = document.querySelector( '.treppen' ), d = JSON.parse( document.getElementById( 't-daten' )?.textContent || 'null' );
	if ( ! main || ! d ) return;
	const $ = ( s ) => main.querySelector( s ), feld = $( '.treppen__feld' ), wahl = $( '[data-wahl]' ), eine = $( '.treppen__eine' ), name = $( '.treppen__name.ist-wahl' ), knoepfe = [ ...main.querySelectorAll( '[data-schritt]' ) ];
	const { oben, hoehe, breit } = feld.dataset, stufe = { s: 1, u: 0, n: -1 }, zug = { s: 'l1-1', u: 'h1', n: 'l1 1' };
	const linien = d.map( ( t ) => { let y = 0; return [ 0, ...[ ...t[ 3 ] ].map( ( k ) => ( y += stufe[ k ] ) ) ]; } );
	let nr = wahl.selectedIndex, gleich = 0;

	const zeige = ( i, sagen ) => {
		if ( ! d[ i ] || i === nr ) return;
		nr = i;
		const [ wer, nach, ganz, kette, satz, adresse ] = d[ i ], ende = linien[ i ].at( -1 );
		wahl.selectedIndex = i;
		eine.setAttribute( 'd', `M0 ${ oben }${ [ ...kette ].map( ( k ) => zug[ k ] ).join( '' ) }` );
		name.textContent = nach;
		name.style.setProperty( '--x', `${ kette.length / breit * 100 }%` );
		name.style.setProperty( '--y', `${ ( oben - ende ) / hoehe * 100 }%` );
		name.classList.toggle( 'ist-neben', kette.length < breit * .75 );
		fest( wer );
		$( '[data-name]' ).textContent = ganz;
		$( '[data-satz]' ).textContent = satz;
		$( '[data-wen]' ).textContent = nach;
		$( '[data-weg]' ).href = adresse;
		knoepfe.forEach( ( k ) => k.setAttribute( 'aria-disabled', String( ! d[ i + +k.dataset.schritt ] ) ) );
		clearTimeout( gleich );
		if ( sagen ) gleich = setTimeout( () => { $( '[data-ansage]' ).textContent = `${ ganz }: ${ satz }`; }, 400 );
	};
	/* Der feste Name tritt zurück, wenn die gewählte Linie dieselbe ist oder ihr Name darüber läge. */
	const fest = ( wer ) => {
		const r = name.getBoundingClientRect();
		main.querySelectorAll( '.treppen__name[data-nr]' ).forEach( ( n ) => {
			const s = n.getBoundingClientRect();
			n.classList.toggle( 'ist-weg', +n.dataset.nr === wer || ( s.left < r.right && s.right > r.left && s.top < r.bottom && s.bottom > r.top ) );
		} );
	};
	const suche = ( e ) => {
		const r = feld.getBoundingClientRect(), x = ( e.clientX - r.left ) / r.width * breit, y = oben - ( e.clientY - r.top ) / r.height * hoehe, kx = r.width / breit, ky = r.height / hoehe;
		let bestes = nr, weit = 30 ** 2;
		linien.forEach( ( l, i ) => l.forEach( ( s, j ) => {
			const w = ( ( j - x ) * kx ) ** 2 + ( ( s - y ) * ky ) ** 2;
			if ( w < weit ) { weit = w; bestes = i; }
		} ) );
		zeige( bestes );
	};
	feld.addEventListener( 'pointerdown', suche );
	feld.addEventListener( 'pointermove', ( e ) => { if ( e.pointerType === 'mouse' || e.buttons ) suche( e ); } );
	wahl.addEventListener( 'change', () => zeige( wahl.selectedIndex, true ) );
	knoepfe.forEach( ( k ) => k.addEventListener( 'click', () => zeige( nr + +k.dataset.schritt, true ) ) );
	fest( d[ nr ][ 0 ] );
	addEventListener( 'resize', () => fest( d[ nr ][ 0 ] ) );
} )();
