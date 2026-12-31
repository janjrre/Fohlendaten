/* Ein Trainer: Finger oder Maus über dem Bild zeigen das Spiel darunter, die zwei Knöpfe gehen eins vor oder zurück. */
( () => {
	const main = document.querySelector( '.bank' ), d = JSON.parse( document.getElementById( 'b-daten' )?.textContent || 'null' );
	if ( ! main || ! d ) return;
	const $ = ( s ) => main.querySelector( s ), feld = $( '[data-feld]' ), wahl = $( '.torseite__wahl' ), knoepfe = [ ...main.querySelectorAll( '[data-schritt]' ) ], zettel = $( '[data-zettel]' ), ansage = document.createElement( 'p' );
	let nr = 0, gleich = 0;
	ansage.className = 'screen-reader-text';
	ansage.setAttribute( 'role', 'status' );
	$( '.torseite__tafel' ).append( ansage );

	const zeige = ( i, sagen ) => {
		if ( ! d[ i ] || i === nr ) return;
		nr = i;
		const [ x, y, stand, wer, danach, adresse ] = d[ i ];
		wahl.style.setProperty( '--x', `${ x }%` );
		wahl.style.setProperty( '--y', `${ y }%` );
		$( '[data-stand]' ).textContent = stand;
		$( '[data-wer]' ).textContent = wer;
		$( '[data-wer]' ).classList.toggle( 'ist-lang', wer.length > 20 );
		$( '[data-nr]' ).textContent = `Spiel ${ i + 1 }\u00a0von\u00a0${ d.length }`;
		$( '[data-danach]' ).textContent = danach;
		if ( zettel ) { zettel.hidden = ! adresse; if ( adresse ) zettel.href = adresse; }
		/* Am Rand nicht disabled: Ein gesperrter Knopf verliert den Fokus. */
		knoepfe.forEach( ( k ) => k.setAttribute( 'aria-disabled', String( ! d[ i + +k.dataset.schritt ] ) ) );
		clearTimeout( gleich );
		if ( sagen ) gleich = setTimeout( () => { ansage.textContent = `Spiel ${ i + 1 }, ${ stand } ${ wer }, ${ danach }`; }, 400 );
	};
	const suche = ( e ) => {
		const r = feld.getBoundingClientRect(), x = ( e.clientX - r.left ) / r.width * 100;
		let bestes = 0;
		d.forEach( ( s, i ) => { if ( Math.abs( s[ 0 ] - x ) < Math.abs( d[ bestes ][ 0 ] - x ) ) bestes = i; } );
		zeige( bestes );
	};
	feld.addEventListener( 'pointerdown', suche );
	feld.addEventListener( 'pointermove', ( e ) => { if ( e.pointerType === 'mouse' || e.buttons ) suche( e ); } );
	knoepfe.forEach( ( k ) => k.addEventListener( 'click', () => zeige( nr + +k.dataset.schritt, true ) ) );
} )();
