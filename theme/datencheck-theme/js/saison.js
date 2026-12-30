/* Saison-Seite: Tabelle umschalten, eine frühere Spielzeit zum Vergleich auswählen und das Ergebnis als Bild teilen. */
( () => {
	const wahl = document.querySelector( '.tabellenwahl' ), knoepfe = [ ...wahl?.children ?? [] ];
	if ( ! wahl ) return;
	wahl.hidden = false;
	document.querySelector( '.tabellenwahl__wir' ).hidden = false;
	knoepfe.forEach( ( k ) => k.addEventListener( 'click', () => {
		knoepfe.forEach( ( x ) => x.setAttribute( 'aria-pressed', x === k ) );
		document.querySelectorAll( '[data-tabelle]' ).forEach( ( t ) => { t.hidden = t.dataset.tabelle !== k.dataset.art; } );
	} ) );
} )();
( () => {
	const wahl = document.querySelector( '#damals-jahr' );
	if ( ! wahl ) return;
	const teil = wahl.closest( '.damals' ), ende = teil.querySelector( '.kurve-ende' ), hoch = +teil.querySelector( '.damals__bild' ).dataset.hoch;
	const kurz = [ ...teil.querySelectorAll( '.damals__kurz button' ) ], bild = teil.querySelector( '[data-bild]' ), satz = teil.querySelector( '.damals__satz' );
	const zeige = () => {
		const o = wahl.selectedOptions[ 0 ];
		teil.querySelectorAll( '.alt' ).forEach( ( p ) => p.classList.toggle( 'ist-gewaehlt', p.dataset.jahr === o.value ) );
		const linie = teil.querySelector( '.ist-gewaehlt' );
		linie.parentNode.append( linie );
		ende.style.bottom = o.dataset.ende / hoch * 100 + '%';
		ende.querySelector( 'b' ).textContent = o.dataset.ende;
		ende.querySelector( 'span' ).textContent = o.text.split( ',' )[ 0 ];
		satz.textContent = o.dataset.satz;
		kurz.forEach( ( k ) => k.setAttribute( 'aria-pressed', k.dataset.jahr === o.value ) );
	};
	const punkte = ( pfad ) => pfad.getAttribute( 'd' ).slice( 1 ).split( 'L' ).map( ( p ) => p.split( ' ' ).map( Number ) );
	wahl.addEventListener( 'change', zeige );
	kurz.forEach( ( k ) => { k.hidden = false; k.addEventListener( 'click', () => { wahl.value = k.dataset.jahr; zeige(); } ); } );
	bild.hidden = ! window.dctBild;
	bild.addEventListener( 'click', () => {
		const o = wahl.selectedOptions[ 0 ], jahr = o.text.split( ',' )[ 0 ], n = bild.dataset.n;
		const [ , damals, schluss ] = o.dataset.satz.match( /: (\d+) Punkte? .*?, (?:\d+ am Ende[^,]*), (.+)\.$/ );
		window.dctBild( {
			ueber: `Gladbachs Punkte nach ${ n } Spielen${ +o.value < 1995 ? ', ein Sieg zählt drei' : `, Saison ${ bild.dataset.saison }` }`, zahl: bild.dataset.punkte,
			satz: `${ jahr } waren es ${ damals }, am Ende ${ schluss === 'Deutscher Meister' ? 'die Meisterschaft' : schluss }`,
			text: `Gladbach hat nach ${ n } Spielen ${ bild.dataset.punkte } Punkte. ${ jahr } waren es ${ damals }.`, datei: `gladbach-saison-${ jahr.replace( '/', '-' ) }`, grafikHoehe: 400,
			grafik: ( c, b, h, f ) => {
				const x = ( i ) => i / 34 * ( b - 90 ), y = ( p ) => p / hoch * ( h - 40 ) + 10;
				const zug = ( weg, farbe, breit ) => { c.beginPath(); weg.forEach( ( [ i, p ] ) => c.lineTo( x( i ), y( p ) ) ); c.strokeStyle = farbe; c.lineWidth = breit; c.lineJoin = 'round'; c.stroke(); };
				teil.querySelectorAll( '.alt' ).forEach( ( p ) => zug( punkte( p ), '#24332c', 2 ) );
				const alt = punkte( teil.querySelector( '.ist-gewaehlt' ) ), wir = punkte( teil.querySelector( '.linie--a' ) ), [ i, p ] = wir.at( -1 );
				zug( alt, f.WEISS, 6 ); zug( wir, f.GRUEN, 9 );
				c.fillStyle = f.GRUEN; c.beginPath(); c.arc( x( i ), y( p ), 14, 0, 7 ); c.fill();
				c.font = '900 52px Sofia';
				// Gegen Ende der Saison steht rechts schon die Zahl von damals.
				if ( i > 28 ) { c.textAlign = 'right'; c.fillText( bild.dataset.punkte, x( i ) + 14, y( p ) + ( p > alt[ i ][ 1 ] ? -32 : 68 ) ); c.textAlign = 'left'; } else c.fillText( bild.dataset.punkte, x( i ) + 26, y( p ) + 18 );
				c.fillStyle = f.WEISS; c.fillText( o.dataset.ende, b - 76, y( alt.at( -1 )[ 1 ] ) + 18 );
				c.fillStyle = f.DUMPF; c.fillRect( 0, h - 30, b - 90, 3 );
			},
		} );
	} );
	zeige();
} )();
