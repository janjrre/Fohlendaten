/* Tippspiel: Die Tipps stehen nur in diesem Browser (localStorage „fd-tipps“), je Tipp fünf Zeichen: drei für die Nummer des Spiels, je eins für die Tore von Heim und Gast. „Tippspiel“ liest und schreibt sie. Auf der Startseite und bei den Spielen steht der eigene Tipp dabei. */
( () => {
	const ORT = 'fd-tipps', MAX = 12;
	const code = ( tipps ) => [ ...tipps ].sort( ( a, b ) => a[ 0 ] - b[ 0 ] ).map( ( [ nr, t ] ) => nr.toString( 36 ).padStart( 3, '0' ) + t[ 0 ].toString( 36 ) + t[ 1 ].toString( 36 ) ).join( '' );
	const lies = ( text ) => new Map( ( String( text || '' ).match( /.{5}/g ) || [] ).filter( ( c ) => /^[0-9a-z]{3}[0-9a-c]{2}$/.test( c ) ).map( ( c ) => [ parseInt( c.slice( 0, 3 ), 36 ), [ parseInt( c[ 3 ], 36 ), parseInt( c[ 4 ], 36 ) ] ] ) );
	const hole = () => { try { return lies( localStorage.getItem( ORT ) ); } catch ( e ) { return new Map(); } };
	/* Ohne Tipps verschwindet auch der Eintrag. Falsch heißt: Der Browser lässt das Speichern nicht zu. */
	const sichere = ( tipps ) => { try { if ( tipps.size ) localStorage.setItem( ORT, code( tipps ) ); else localStorage.removeItem( ORT ); return true; } catch ( e ) { return false; } };
	/* Vier Punkte für das genaue Ergebnis, drei für die Tordifferenz, zwei für den Ausgang. Beim Remis stimmt die Differenz immer, sie bringt nichts extra. Dieselbe Regel wie in inc/tippspiel.php. */
	const punkte = ( t, e ) => {
		if ( t[ 0 ] === e[ 0 ] && t[ 1 ] === e[ 1 ] ) return 4;
		const a = t[ 0 ] - t[ 1 ], b = e[ 0 ] - e[ 1 ];
		return Math.sign( a ) !== Math.sign( b ) ? 0 : a && a === b ? 3 : 2;
	};
	const wort = ( n ) => ( n === 0 ? 'keinen Punkt' : `${ [ '', '', 'zwei', 'drei', 'vier' ][ n ] } Punkte` );
	window.dctTipp = { ORT, MAX, code, lies, hole, sichere, punkte, wort };

	const zettel = document.querySelectorAll( '[data-tipp]' );
	if ( ! zettel.length ) return;
	const zeige = () => {
		const mein = hole();
		zettel.forEach( ( e ) => {
			const t = mein.get( +e.dataset.tipp ), a = e.querySelector( 'a' ), vor = +e.dataset.zeit > Date.now() / 1000, ende = e.dataset.ende ? e.dataset.ende.split( ':' ).map( Number ) : null;
			e.hidden = ! t && ! vor;
			a.textContent = t ? ( ende ? `Dein Tipp war ${ t.join( ':' ) }, dafür gibt es ${ wort( punkte( t, ende ) ) }` : `Dein Tipp: ${ t.join( ':' ) }` ) : 'Tipp das Ergebnis';
		} );
	};
	addEventListener( 'storage', ( e ) => { if ( e.key === ORT || e.key === null ) zeige(); } );
	addEventListener( 'pageshow', zeige );
	zeige();
} )();
