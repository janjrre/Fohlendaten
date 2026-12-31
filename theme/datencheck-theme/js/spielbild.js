/* Ein Spiel als Bild: Tafel mit dem Ergebnis, darunter auf Weiß der Verlauf als Stufen und die Torschützen, vor dem Anpfiff die Chancen. */
( () => {
	const knopf = document.querySelector( '[data-spielbild]' );
	if ( ! knopf ) return;
	if ( ! window.dctBild ) { knopf.hidden = true; return; }
	const d = JSON.parse( knopf.dataset.spielbild ), GRUEN = '#00803c', GRAU = '#b7c1ba', SCHWARZ = '#0a1210', LEISE = '#52625a', LINIE = '#d3dbd6';
	const farbe = ( n ) => n > 0 ? GRUEN : ( n < 0 ? SCHWARZ : GRAU );
	// So groß wie gewünscht, kleiner nur, wenn es sonst nicht passt.
	const passend = ( c, art, familie, gross, klein, text, breite ) => { let g = gross + 1; do { g--; c.font = `${ art } ${ g }px ${ familie }`; } while ( g > klein && c.measureText( text ).width > breite ); return g; };

	const tafel = ( c, b, y, rh ) => d.teams.forEach( ( name, i ) => {
		const wir = d.heim === ! i, oben = y + i * ( rh + 6 ), feld = d.stand ? rh * 1.15 : 0, mitte = oben + rh / 2;
		c.fillStyle = wir ? GRUEN : '#fff';
		c.fillRect( 0, oben, b - ( feld ? feld + 6 : 0 ), rh );
		if ( feld ) c.fillRect( b - feld, oben, feld, rh );
		c.fillStyle = wir ? '#fff' : SCHWARZ;
		const g = passend( c, 900, 'Sofia', Math.round( rh * .68 ), 40, name, b - feld - 70 );
		c.fillText( name, 32, mitte + g * .36 );
		if ( ! feld ) return;
		const s = Math.round( rh * .74 );
		c.font = `900 ${ s }px Sofia`; c.textAlign = 'center'; c.fillText( d.stand[ i ], b - feld / 2, mitte + s * .36 ); c.textAlign = 'left';
	} );

	const auf = Math.max( 0, ...( d.tore || [] ).map( ( t ) => t[ 1 ] ) ), ab = Math.max( 0, ...( d.tore || [] ).map( ( t ) => -t[ 1 ] ) ), DICK = auf + ab ? 16 : 56;

	/* Wie auf der Seite: nach oben, wenn Gladbach führt, nach unten, wenn es zurückliegt. Je klarer, desto weiter. */
	const verlauf = ( c, b, y, h ) => {
		const x0 = 112, spaet = d.tore.some( ( t ) => t[ 0 ] >= d.dauer ) ? 3 : 0, x = ( m ) => Math.round( x0 + m / ( d.dauer + spaet ) * ( b - x0 ) );
		const u = ( h - DICK ) / Math.max( 1, auf + ab ), achse = Math.round( y + auf * u );
		c.fillStyle = LINIE;
		[ 45, 90 ].filter( ( m ) => m < d.dauer ).forEach( ( m ) => c.fillRect( x( m ) - 1, y - 12, 3, h + 24 ) );
		let von = 0, diff = 0;
		const feld = ( bis ) => {
			c.fillStyle = farbe( diff );
			const hoch = Math.round( Math.abs( diff ) * u );
			c.fillRect( x( von ), diff > 0 ? achse - hoch : achse, x( bis ) - x( von ), hoch + DICK );
			von = bis;
		};
		d.tore.forEach( ( t ) => { if ( t[ 0 ] > von ) feld( t[ 0 ] ); diff = t[ 1 ]; } );
		feld( d.dauer + spaet );
		c.fillStyle = LEISE; c.font = '400 28px Instrument';
		if ( auf ) c.fillText( 'vorn', 0, achse - Math.min( u / 2 - 8, 24 ) );
		if ( ab ) c.fillText( 'hinten', 0, achse + DICK + Math.min( u / 2 + 10, 44 ) );
		const unten = y + h + 48;
		c.fillText( 'Anpfiff', x0, unten );
		c.textAlign = 'center'; c.fillText( d.dauer > 90 ? 'Pause' : 'Halbzeit', x( 45 ), unten );
		if ( d.dauer > 90 ) c.fillText( '90.', x( 90 ), unten );
		c.textAlign = 'right'; c.fillText( 'Abpfiff', b, unten ); c.textAlign = 'left';
	};

	const liste = ( c, b, y, spalten, zeilen, zh ) => {
		const breit = ( b - ( spalten - 1 ) * 28 ) / spalten, hoch = zh - 12, kb = Math.round( hoch * 1.5 ), luft = Math.round( hoch * .28 );
		const wer = ( t ) => t[ 3 ] || 'Torschütze fehlt', art = ( t ) => t[ 5 ] ? 600 : 400;
		// Alle Namen gleich groß. Nur wenn wenige nicht passen, werden die allein kleiner.
		let g = Math.round( Math.min( 40, hoch * .62 ) ) + 1;
		const breite = ( t, g ) => { c.font = `${ art( t ) } ${ g }px Instrument`; const w = c.measureText( wer( t ) + ' ' ).width; c.font = `400 ${ g }px Instrument`; return w + c.measureText( t[ 4 ] ).width; };
		do { g--; } while ( g > 17 && d.tore.filter( ( t ) => breite( t, g ) > breit - kb - luft ).length > d.tore.length / 5 );
		d.tore.forEach( ( t, i ) => {
			const x = Math.floor( i / zeilen ) * ( breit + 28 ), oben = y + i % zeilen * zh;
			let k = g;
			while ( k > 17 && breite( t, k ) > breit - kb - luft ) k--;
			const grund = oben + hoch / 2 + k * .34;
			c.fillStyle = farbe( t[ 1 ] ); c.fillRect( x, oben, kb, hoch );
			c.fillStyle = t[ 1 ] ? '#fff' : SCHWARZ; c.textAlign = 'center';
			const s = passend( c, 900, 'Sofia', Math.round( hoch * .66 ), 18, t[ 2 ], kb - 12 );
			c.fillText( t[ 2 ], x + kb / 2, oben + hoch / 2 + s * .36 ); c.textAlign = 'left';
			c.font = `${ art( t ) } ${ k }px Instrument`; c.fillStyle = SCHWARZ; c.fillText( wer( t ), x + kb + luft, grund );
			const w = c.measureText( wer( t ) + ' ' ).width;
			c.font = `400 ${ k }px Instrument`; c.fillStyle = LEISE; c.fillText( t[ 4 ], x + kb + luft + w, grund );
		} );
	};

	const chancen = ( c, b, y ) => {
		c.fillStyle = SCHWARZ; c.font = '600 34px Instrument'; c.fillText( 'Chancen in Prozent', 0, y + 26 );
		const namen = [ 'Sieg', 'Remis', 'Niederlage' ], frei = b - 12;
		let x = 0, lx = 0;
		d.chancen.forEach( ( z, i ) => {
			const w = z / 100 * frei, f = farbe( 1 - i );
			c.fillStyle = f; c.fillRect( x, y + 58, w, 130 );
			c.fillStyle = 1 === i ? SCHWARZ : '#fff';
			const g = passend( c, 900, 'Sofia', 76, 20, String( z ), w - 14 );
			c.textAlign = 'center'; c.fillText( z, x + w / 2, y + 58 + 65 + g * .36 ); c.textAlign = 'left';
			x += w + 6;
			c.fillStyle = f; c.fillRect( lx, y + 224, 26, 26 );
			c.fillStyle = SCHWARZ; c.font = '400 32px Instrument'; c.fillText( namen[ i ], lx + 40, y + 248 );
			lx += c.measureText( namen[ i ] ).width + 84;
		} );
	};

	const grafik = ( c, b, h ) => {
		const n = d.tore?.length || 0, spalten = n > 12 ? 3 : ( n > 4 ? 2 : 1 ), zeilen = Math.ceil( n / spalten ), zusatz = d.zusatz ? 60 : 0, luft = n > 8 ? 42 : 48, KLEIN = n > 8 ? 96 : 104, GROSS = 176;
		// Fest sind Ränder und Beschriftung. Erst wächst die Tafel, dann die Liste, dann der Verlauf.
		const rand = 6 + zusatz + luft, fest = d.tore ? 2 * luft + 60 + ( n ? 28 : 0 ) : 0;
		const stufen = auf + ab, zh = n ? Math.max( 40, Math.min( n > 8 ? 60 : ( n > 4 ? 72 : 80 ), ( h - rand - 2 * KLEIN - fest - Math.max( 120, stufen * 14 ) ) / zeilen ) ) : 0;
		const platz = h - rand - fest - zeilen * zh, rh = d.tore ? Math.max( KLEIN, Math.min( GROSS, ( platz - ( stufen ? DICK + stufen * Math.min( 90, 260 / stufen ) : DICK ) ) / 2 ) ) : Math.min( 200, ( platz - ( d.chancen ? 330 : 0 ) ) / 2 );
		const hoch = d.tore ? Math.min( platz - 2 * rh, stufen ? DICK + stufen * 130 : DICK ) : 0, feld = d.chancen ? 330 : ( d.tore ? fest + zeilen * zh + hoch : 0 );
		const oben = Math.max( 0, h - rand - 2 * rh - feld ) / 2;
		tafel( c, b, oben, rh );
		if ( zusatz ) { c.fillStyle = '#dbe3de'; c.font = '400 36px Instrument'; c.fillText( d.zusatz, 0, oben + 2 * rh + 58 ); }
		if ( ! feld ) return;
		// Auf Weiß, damit Schwarz für den Gegner zu sehen ist. Das Feld geht vom Streifen links bis an den rechten Rand.
		c.fillStyle = '#fff'; c.fillRect( -72, h - feld, b + 144, feld );
		if ( d.chancen ) { chancen( c, b, h - feld + 44 ); return; }
		verlauf( c, b, h - feld + luft, hoch );
		if ( n ) liste( c, b, h - feld + luft + hoch + 88, spalten, zeilen, zh );
	};

	knopf.addEventListener( 'click', async () => {
		const paar = d.teams.join( ' gegen ' ) + ( d.stand ? ` ${ d.stand.join( ':' ) }` : '' ), satz = /[.!?]$/.test( d.titel ) ? d.titel : `${ d.titel }.`, namen = ( d.tore || [] ).map( ( t ) => t[ 3 ] + t[ 4 ] ).join( '' );
		await Promise.all( [ document.fonts.load( '900 60px Sofia', d.teams.join( '' ) + '0123456789:' ), document.fonts.load( '400 30px Instrument', namen + 'a' ), document.fonts.load( '600 30px Instrument', namen + 'a' ) ] ).catch( () => {} );
		window.dctBild( {
			ueber: d.ueber, zahl: '', satz: d.titel, datei: d.datei, text: `${ paar }${ d.zusatz ? `, ${ d.zusatz }` : '' }: ${ satz }`, grafik,
			alt: `${ paar }, ${ d.ueber }. ${ satz }` + ( d.chancen ? ` Chancen: Sieg ${ d.chancen[ 0 ] }, Remis ${ d.chancen[ 1 ] }, Niederlage ${ d.chancen[ 2 ] } Prozent.` : '' ) + ( d.tore?.length ? ` Tore: ${ d.tore.map( ( t ) => `${ t[ 2 ] } ${ t[ 3 ] } ${ t[ 4 ] }`.trim() ).join( ', ' ).replace( /\.$/, '' ) }.` : '' ),
		} );
	} );
} )();
