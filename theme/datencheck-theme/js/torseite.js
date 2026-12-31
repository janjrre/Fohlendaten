/* Ein Torjäger: Finger oder Maus über dem Bild zeigen das nächstgelegene Tor, die zwei Knöpfe gehen eins vor oder zurück. */
( () => {
	const main = document.querySelector( '.torseite' ), d = JSON.parse( document.getElementById( 's-daten' )?.textContent || 'null' );
	if ( ! main || ! d ) return;
	const $ = ( s ) => main.querySelector( s ), feld = $( '[data-feld]' ), wahl = $( '.torseite__wahl' ), knoepfe = [ ...main.querySelectorAll( '[data-schritt]' ) ], zettel = $( '[data-zettel]' ), ansage = document.createElement( 'p' );
	let nr = 0, gleich = 0;
	ansage.className = 'screen-reader-text';
	ansage.setAttribute( 'role', 'status' );
	$( '.torseite__tafel' ).append( ansage );

	const zeige = ( i, sagen ) => {
		if ( ! d.tore[ i ] || i === nr ) return;
		nr = i;
		const [ x, y, spiel, stand, wann ] = d.tore[ i ], [ text, adresse ] = d.spiele[ spiel ];
		wahl.style.setProperty( '--x', `${ x }%` );
		wahl.style.setProperty( '--y', `${ y }%` );
		$( '[data-stand]' ).textContent = stand;
		$( '[data-wann]' ).textContent = wann;
		$( '[data-nr]' ).textContent = `Tor ${ i + 1 }\u00a0von\u00a0${ d.tore.length }`;
		$( '[data-spiel]' ).textContent = text;
		if ( zettel ) { zettel.hidden = ! adresse; if ( adresse ) zettel.href = adresse; }
		/* Am Rand nicht disabled: Ein gesperrter Knopf verliert den Fokus. */
		knoepfe.forEach( ( k ) => k.setAttribute( 'aria-disabled', String( ! d.tore[ i + +k.dataset.schritt ] ) ) );
		clearTimeout( gleich );
		if ( sagen ) gleich = setTimeout( () => { ansage.textContent = `Tor ${ i + 1 }, ${ wann } zum ${ stand }. Endstand ${ text }`; }, 400 );
	};
	const suche = ( e ) => {
		const r = feld.getBoundingClientRect(), px = e.clientX - r.left, py = e.clientY - r.top;
		let bester = nr, weit = Infinity;
		d.tore.forEach( ( [ x, y ], i ) => { const a = ( x / 100 * r.width - px ) ** 2 + ( y / 100 * r.height - py ) ** 2; if ( a < weit ) { weit = a; bester = i; } } );
		zeige( bester );
	};
	feld.addEventListener( 'pointerdown', suche );
	feld.addEventListener( 'pointermove', ( e ) => { if ( e.pointerType === 'mouse' || e.buttons ) suche( e ); } );
	knoepfe.forEach( ( k ) => k.addEventListener( 'click', () => zeige( nr + +k.dataset.schritt, true ) ) );
} )();
