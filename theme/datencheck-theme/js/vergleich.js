/* Spielervergleich: neue Auswahl lädt sofort, mit der Tastatur erst auf Knopfdruck, das Ergebnis gibt es als Bild zum Teilen. */
( () => {
	const form = document.querySelector( '.zweikampf form' );
	if ( ! form ) return;
	const [ a, b ] = form.querySelectorAll( 'select' );
	let zuletzt = [ a.value, b.value ], zeiger = false;
	// Zweimal derselbe heißt: Die beiden tauschen die Seiten.
	const tausche = () => { if ( a.value === b.value ) { if ( a.value === zuletzt[ 1 ] ) b.value = zuletzt[ 0 ]; else a.value = zuletzt[ 1 ]; } };
	// Mit Maus und Finger lädt die Auswahl sofort. Mit den Pfeiltasten springt sie von Name zu Name, da käme man nie bis zum dritten. Dann erscheint der Knopf.
	const mitKnopf = () => { zeiger = false; form.classList.remove( 'ist-flink' ); };
	form.classList.add( 'ist-flink' );
	form.addEventListener( 'pointerdown', () => { zeiger = true; } );
	form.addEventListener( 'keydown', mitKnopf );
	form.addEventListener( 'keyup', mitKnopf );
	form.addEventListener( 'submit', tausche );
	form.addEventListener( 'change', () => {
		if ( ! zeiger ) { mitKnopf(); return; }
		if ( form.requestSubmit ) form.requestSubmit(); else { tausche(); form.submit(); }
	} );
	// Nach „Zurück“ zeigt mancher Browser die alte Auswahl über den neuen Zahlen.
	addEventListener( 'pageshow', () => { form.reset(); zuletzt = [ a.value, b.value ]; } );

	const knopf = document.querySelector( '[data-bild]' );
	if ( ! knopf || ! window.dctBild ) return;
	const zeilen = [ ...document.querySelectorAll( '.gegenueber tbody tr' ) ].map( ( tr ) => {
		const [ x, y ] = tr.querySelectorAll( 'td' ), w = ( z ) => parseFloat( z.querySelector( 'i' ).style.getPropertyValue( '--w' ) );
		return { name: tr.querySelector( 'th' ).firstChild.textContent.trim().replaceAll( '\u00ad', '' ), x: x.textContent.trim(), y: y.textContent.trim(), wx: w( x ), wy: w( y ), besser: x.className ? -1 : y.className ? 1 : 0 };
	} );
	const namen = [ ...document.querySelectorAll( '.zweikampf__namen a' ) ].map( ( n ) => n.textContent ), urteil = document.querySelector( '[data-urteil]' ).textContent;
	// Aufs Bild kommen die sechs Werte, in denen die beiden am weitesten auseinander liegen.
	const wahl = zeilen.filter( ( z ) => z.besser ).sort( ( p, q ) => Math.abs( q.wx - q.wy ) - Math.abs( p.wx - p.wy ) ).slice( 0, 6 );
	if ( wahl.length < 4 ) return;
	knopf.hidden = false;
	knopf.addEventListener( 'click', () => {
		const lang = `${ namen[ 0 ] } und ${ namen[ 1 ] } im Vergleich`;
		window.dctBild( {
			ueber: 'Spielervergleich, je 90 Minuten', zahl: '', satz: `${ namen[ 0 ] } oder ${ namen[ 1 ] }?`, datei: `vergleich-${ a.value }-${ b.value }`, text: `${ urteil }`, url: location.href.split( '#' )[ 0 ], alt: `${ lang }. ${ wahl.map( ( z ) => `${ z.name }: ${ z.x } zu ${ z.y }` ).join( ', ' ) }`,
			grafik: ( c, breit, hoch, f ) => {
				// Wie auf der Seite: links grün, rechts die andere Farbe, die Namen darüber. Fett und hell ist der bessere Wert.
				const mitte = breit / 2, je = ( hoch - 90 ) / wahl.length, balken = Math.min( 44, je * .34 );
				c.font = '900 48px Sofia';
				[ [ f.GRUEN, 'left', 0 ], [ f.WEISS, 'right', breit ] ].forEach( ( [ farbe, wo, x ], i ) => { c.fillStyle = farbe; c.textAlign = wo; c.fillText( namen[ i ], x, 40 ); } );
				wahl.forEach( ( z, i ) => {
					const y = 80 + i * je;
					c.textAlign = 'center'; c.fillStyle = f.MATT; c.font = '600 32px Instrument'; c.fillText( z.name, mitte, y + 30 );
					[ [ z.x, z.wx, -1 ], [ z.y, z.wy, 1 ] ].forEach( ( [ text, w, seite ] ) => {
						const l = ( mitte - 150 ) * w / 100;
						c.fillStyle = seite < 0 ? f.GRUEN : f.WEISS;
						if ( l > 1 ) c.fillRect( seite < 0 ? mitte - 4 - l : mitte + 4, y + 48, l, balken );
						c.fillStyle = z.besser === seite ? f.WEISS : f.GRAU; c.font = `${ z.besser === seite ? 900 : 500 } 50px Sofia`; c.textAlign = seite < 0 ? 'left' : 'right';
						c.fillText( text, seite < 0 ? 0 : breit, y + 48 + balken * .9 );
					} );
				} );
				c.textAlign = 'left';
			},
		} );
	} );
} )();
