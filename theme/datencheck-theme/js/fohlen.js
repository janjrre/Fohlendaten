/* Die jüngsten Torschützen: Auswahlfeld, Pfeile und Maus oder Finger im Bild heben alle Tore eines Schützen hervor. */
( () => {
	const main = document.querySelector( '.fohlen__feld' ), d = JSON.parse( document.getElementById( 'f-daten' )?.textContent || 'null' );
	if ( ! main || ! d ) return;
	const $ = ( s ) => main.querySelector( s ), feld = $( '.fohlen__punkte' ), wahl = $( '[data-wahl]' ), eine = $( '.fohlen__eine' ), name = $( '.fohlen__name' ), weg = $( '[data-weg]' ), knoepfe = [ ...main.querySelectorAll( '[data-schritt]' ) ];
	const { hoehe, breit } = feld.dataset;
	const pfade = [ ...main.querySelectorAll( '.fohlen__alle g' ) ].map( ( g ) => [ ...g.children ].map( ( p ) => p.getAttribute( 'd' ) ).join( '' ) );
	const punkte = pfade.map( ( p ) => [ ...p.matchAll( /M(-?\d+) (-?\d+)/g ) ].map( ( t ) => [ +t[ 1 ], +t[ 2 ] ] ) );
	let nr = wahl.selectedIndex, gleich = 0;

	/* Der Name steht am letzten Tor. Nah am rechten Rand rückt er nach links. */
	const stell = () => {
		const ende = punkte[ nr ].reduce( ( a, b ) => ( b[ 0 ] > a[ 0 ] ? b : a ) );
		name.style.setProperty( '--x', `${ ende[ 0 ] / breit * 100 }%` );
		name.style.setProperty( '--y', `${ ende[ 1 ] / hoehe * 100 }%` );
		name.classList.toggle( 'ist-links', ende[ 0 ] / breit * feld.clientWidth + name.offsetWidth + 14 > feld.clientWidth );
	};
	const zeige = ( i, sagen ) => {
		if ( ! d[ i ] || i === nr ) return;
		nr = i;
		const [ ganz, nach, satz, adresse ] = d[ i ];
		wahl.selectedIndex = i;
		eine.setAttribute( 'd', pfade[ i ] );
		name.textContent = nach;
		$( '[data-name]' ).textContent = ganz;
		$( '[data-satz]' ).textContent = satz;
		if ( weg ) {
			$( '[data-wen]' ).textContent = nach;
			weg.href = adresse;
		}
		stell();
		knoepfe.forEach( ( k ) => k.setAttribute( 'aria-disabled', String( ! d[ i + +k.dataset.schritt ] ) ) );
		clearTimeout( gleich );
		if ( sagen ) gleich = setTimeout( () => { $( '[data-ansage]' ).textContent = `${ ganz }: ${ satz }`; }, 400 );
	};
	const suche = ( e ) => {
		const r = feld.getBoundingClientRect(), x = e.clientX - r.left, y = e.clientY - r.top, kx = r.width / breit, ky = r.height / hoehe;
		let bestes = nr, weit = 24 ** 2;
		punkte.forEach( ( l, i ) => l.forEach( ( p ) => {
			const w = ( p[ 0 ] * kx - x ) ** 2 + ( p[ 1 ] * ky - y ) ** 2;
			if ( w < weit ) { weit = w; bestes = i; }
		} ) );
		zeige( bestes );
	};
	feld.addEventListener( 'pointerdown', suche );
	feld.addEventListener( 'pointermove', ( e ) => { if ( e.pointerType === 'mouse' || e.buttons ) suche( e ); } );
	wahl.addEventListener( 'change', () => zeige( wahl.selectedIndex, true ) );
	knoepfe.forEach( ( k ) => k.addEventListener( 'click', () => zeige( nr + +k.dataset.schritt, true ) ) );
	stell();
	addEventListener( 'resize', stell );
} )();
