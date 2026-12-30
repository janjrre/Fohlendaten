/* Bei welchen Spielen jemand im Stadion war, steht nur in diesem Browser (localStorage „fd-spiele“): je Spiel drei Zeichen, die Tage seit dem 1. Januar 1965. „Deine Spiele“ liest und schreibt dieselbe Liste. Auf dem Spielzettel setzt ein Häkchen das eine Spiel dazu. */
( () => {
	const ORT = 'fd-spiele', NULL = Date.UTC( 1965, 0, 1 ), TAG = 864e5;
	const code = ( liste ) => [ ...liste ].sort( ( a, b ) => a - b ).map( ( t ) => Math.round( ( Date.UTC( Math.floor( t / 1e4 ), Math.floor( t / 100 ) % 100 - 1, t % 100 ) - NULL ) / TAG ).toString( 36 ).padStart( 3, '0' ) ).join( '' );
	const lies = ( text ) => new Set( ( String( text || '' ).match( /[0-9a-z]{3}/g ) || [] ).map( ( c ) => { const t = new Date( NULL + parseInt( c, 36 ) * TAG ); return t.getUTCFullYear() * 1e4 + ( t.getUTCMonth() + 1 ) * 100 + t.getUTCDate(); } ) );
	const hole = () => { try { return lies( localStorage.getItem( ORT ) ); } catch ( e ) { return new Set(); } };
	/* Ist die Liste leer, verschwindet auch der Eintrag. Falsch heißt: Der Browser lässt das Speichern nicht zu. */
	const sichere = ( liste ) => { try { if ( liste.size ) localStorage.setItem( ORT, code( liste ) ); else localStorage.removeItem( ORT ); return true; } catch ( e ) { return false; } };
	window.dctDabei = { ORT, code, lies, hole, sichere };

	const kasten = document.querySelector( '[data-dabei]' );
	if ( ! kasten ) return;
	const haken = kasten.querySelector( 'input' ), weg = kasten.querySelector( 'a' ), tag = +haken.value;
	const zeige = () => { const n = hole(); haken.checked = n.has( tag ); weg.hidden = ! n.size; weg.textContent = n.size === 1 ? 'Deine Bilanz' : `Deine Bilanz aus ${ n.size.toLocaleString( 'de-DE' ) } Spielen`; };
	haken.addEventListener( 'change', () => {
		const n = hole();
		if ( haken.checked ) n.add( tag ); else n.delete( tag );
		if ( sichere( n ) ) return zeige();
		haken.checked = false;
		kasten.querySelector( '[role="status"]' ).textContent = 'Dein Browser merkt sich hier nichts.';
	} );
	addEventListener( 'storage', ( e ) => { if ( e.key === ORT || e.key === null ) zeige(); } );
	addEventListener( 'pageshow', zeige );
	zeige();
	kasten.hidden = false;
} )();
