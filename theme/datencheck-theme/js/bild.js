/* Bild zum Teilen: zeichnet das Ergebnis im Browser auf eine Karte und zeigt sie zum Teilen oder Speichern. Hochgeladen wird nichts. */
window.dctBild = ( () => {
	const B = 1080, H = 1350, L = 132, BREIT = B - L - 72, WEISS = '#fff', SCHWARZ = '#0a1210', GRUEN = '#46c983', MATT = '#aebab3', DUMPF = '#55655c', GRAU = '#c3cdc6';
	const adresse = () => ( document.querySelector( 'link[rel="canonical"]' )?.href || location.origin + location.pathname );

	/* Bricht den Text so um, dass die Zeilen ähnlich lang werden. */
	const umbruch = ( c, text, breite ) => {
		const legen = ( b ) => text.split( ' ' ).reduce( ( z, w ) => { const l = z.at( -1 ), n = l ? `${ l } ${ w }` : w; if ( l && c.measureText( n ).width > b ) z.push( w ); else z[ z.length - 1 ] = n; return z; }, [ '' ] );
		const n = legen( breite ).length;
		let b = breite;
		while ( b > breite * .55 && legen( b - 20 ).length === n ) b -= 20;
		return legen( b );
	};
	/* „36 : 21“: Was zur grünen Linie gehört, steht in Grün, der Rest in der Farbe davor. */
	const zweifarbig = ( c, text, vorn, x, y ) => {
		if ( ! vorn || ! text.startsWith( vorn ) ) { c.fillText( text, x, y ); return; }
		c.fillText( text.slice( vorn.length ), x + c.measureText( vorn ).width, y );
		c.fillStyle = GRUEN; c.fillText( vorn, x, y );
	};
	const schreibe = ( c, zeilen, y, hoehe ) => { zeilen.forEach( ( z, i ) => c.fillText( z, L, y + i * hoehe ) ); return y + ( zeilen.length - 1 ) * hoehe; };

	const male = async ( k ) => {
		await Promise.all( [ document.fonts.load( '900 100px Sofia', k.zahl + k.satz ), document.fonts.load( '600 40px Instrument', k.ueber + adresse() ), document.fonts.load( '400 40px Instrument', 'a' ) ] );
		const l = document.createElement( 'canvas' ), c = l.getContext( '2d' );
		// Ein Hintergrund fürs Handy ist nur die Grafik, in seiner eigenen Größe.
		if ( k.ganz ) {
			[ l.width, l.height ] = k.ganz;
			k.grafik( c, ...k.ganz, { WEISS, SCHWARZ, GRUEN, MATT, DUMPF, GRAU } );
			return new Promise( ( ja, nein ) => l.toBlob( ( b ) => b ? ja( b ) : nein(), 'image/png' ) );
		}
		l.width = B; l.height = H;
		c.fillStyle = SCHWARZ; c.fillRect( 0, 0, B, H );
		// Die Streifen vom Trikot der 70er
		[ [ WEISS, 0, .22 ], [ SCHWARZ, .22, .32 ], [ '#00803c', .32, .68 ], [ SCHWARZ, .68, .78 ], [ WEISS, .78, 1 ] ].forEach( ( [ f, a, b ] ) => { c.fillStyle = f; c.fillRect( a * 60, 0, ( b - a ) * 60, H ); } );
		c.textBaseline = 'alphabetic';

		// Unten: Adresse der Seite, lange etwas kleiner
		const wo = adresse().replace( /^https?:\/\/(www\.)?|\/$/g, '' );
		let wg = 35;
		do { wg--; c.font = `600 ${ wg }px Instrument`; } while ( c.measureText( wo ).width > BREIT && wg > 20 );
		c.fillStyle = WEISS; c.fillText( wo, L, H - 72 );

		// Oben: worum es geht
		c.font = '600 46px Instrument';
		const worum = umbruch( c, k.ueber, BREIT );
		let y = 128;
		if ( k.gruen && worum.length === 1 ) zweifarbig( c, k.ueber, k.gruen[ 0 ], L, y );
		else y = schreibe( c, worum, y, 60 );

		// Ohne Zahl steht der Satz oben und die Grafik füllt den Rest.
		if ( ! k.zahl ) {
			let g = 132;
			do { g -= 4; c.font = `900 ${ g }px Sofia`; } while ( c.measureText( k.satz ).width > BREIT && g > 76 );
			const gy = schreibe( c, umbruch( c, k.satz, BREIT ), y + 34 + g * .74, g * .95 ) + 44;
			c.save(); c.translate( L, gy ); k.grafik( c, BREIT, H - 142 - gy, { WEISS, SCHWARZ, GRUEN, MATT, DUMPF, GRAU } ); c.restore();
			return new Promise( ( ja, nein ) => l.toBlob( ( b ) => b ? ja( b ) : nein(), 'image/png' ) );
		}

		// Über der Adresse die Grafik, darüber der Satz. Was dazwischen bleibt, bekommt die Zahl.
		const unten = H - 150, gh = k.grafikHoehe || 250, gy = unten - gh;
		c.save(); c.translate( L, gy ); k.grafik( c, BREIT, gh, { WEISS, SCHWARZ, GRUEN, MATT, DUMPF, GRAU } ); c.restore();
		let gr = 92, sz;
		do { gr -= 6; c.font = `900 ${ gr }px Sofia`; sz = umbruch( c, k.satz, BREIT ); } while ( sz.length > 3 && gr > 56 );
		const sy = gy - 76 - ( sz.length - 1 ) * gr;
		c.fillStyle = WEISS; schreibe( c, sz, sy, gr );
		const platz = sy - gr - y - 84;
		c.font = '900 1000px Sofia';
		const m = c.measureText( k.zahl ), hoch = m.actualBoundingBoxAscent + m.actualBoundingBoxDescent, groesse = Math.min( 1000 * BREIT / m.width, 1000 * platz / hoch, 780 );
		c.font = `900 ${ groesse }px Sofia`; c.fillStyle = k.farbe || GRUEN;
		const mass = c.measureText( k.zahl );
		zweifarbig( c, k.zahl, k.gruen?.[ 1 ], L + mass.actualBoundingBoxLeft, y + 54 + ( platz - groesse * hoch / 1000 ) / 2 + mass.actualBoundingBoxAscent );
		return new Promise( ( ja, nein ) => l.toBlob( ( b ) => b ? ja( b ) : nein(), 'image/png' ) );
	};

	let fenster = null, karte = null, datei = null;
	const bau = () => {
		fenster = document.createElement( 'dialog' );
		fenster.className = 'bildkarte';
		fenster.setAttribute( 'aria-label', 'Bild zum Teilen' );
		fenster.innerHTML = '<img width="1080" height="1350" alt=""><div><button type="button" class="knopf" data-los></button><button type="button" data-link>Link kopieren</button><button type="button" data-zu>Schließen</button><span role="status"></span></div>';
		const sag = fenster.querySelector( '[role="status"]' ), text = () => `${ karte.text } ${ karte.url }`;
		fenster.addEventListener( 'click', async ( e ) => {
			if ( e.target === fenster || e.target.closest( '[data-zu]' ) ) fenster.close();
			if ( e.target.closest( '[data-link]' ) ) navigator.clipboard?.writeText( text() ).then( () => { sag.textContent = 'Text und Link sind kopiert.'; }, () => { sag.textContent = karte.url; } );
			if ( ! e.target.closest( '[data-los]' ) ) return;
			if ( fenster.dataset.art === 'teilen' ) { navigator.share( { files: [ datei ], text: text() } ).catch( () => {} ); return; }
			const a = document.createElement( 'a' );
			a.href = fenster.querySelector( 'img' ).src; a.download = datei.name; a.click();
			sag.textContent = 'Das Bild liegt bei deinen Downloads.';
		} );
		fenster.addEventListener( 'close', () => { URL.revokeObjectURL( fenster.querySelector( 'img' ).src ); } );
		document.body.append( fenster );
	};

	/* ganz: [ Breite, Höhe ] für ein Bild, das nur aus der Grafik besteht. k: ueber, zahl (oder leer), farbe der Zahl (sonst Grün), gruen: [ Anfang von ueber, Anfang der Zahl ] in Grün, satz, grafik( c, b, h, farben ), text, url, datei, alt. Liefert false, wenn der Browser das nicht kann. */
	return async ( k ) => {
		if ( ! window.HTMLDialogElement ) return false;
		let blob;
		try { blob = await male( k ); } catch ( e ) { return false; }
		if ( ! fenster ) bau();
		karte = { url: adresse(), ...k };
		datei = new File( [ blob ], `${ k.datei }.png`, { type: 'image/png' } );
		const kann = matchMedia( '(pointer:coarse)' ).matches && navigator.canShare?.( { files: [ datei ] } );
		fenster.dataset.art = kann ? 'teilen' : 'laden';
		fenster.querySelector( '[data-los]' ).textContent = kann ? 'Bild teilen' : 'Bild speichern';
		fenster.querySelector( '[role="status"]' ).textContent = '';
		const bild = fenster.querySelector( 'img' );
		[ bild.width, bild.height ] = k.ganz || [ B, H ];
		bild.src = URL.createObjectURL( blob );
		bild.alt = k.alt || `${ k.ueber }: ${ k.zahl.replace( /\.$/, '' ) }. ${ k.satz }`;
		fenster.showModal();
		return true;
	};
} )();
