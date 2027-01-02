/* Seite „Wie ging das aus?“: Minute, Spielstand und Ort einstellen. Rechnet und schreibt wie inc/ausgang.php. Die Wahl steht nur in der Adresse, gespeichert wird nichts. */
( () => {
	const kopf = document.querySelector( '[data-ausgang]' ), main = kopf?.parentElement;
	if ( ! kopf ) return;
	const d = JSON.parse( kopf.querySelector( 'script' ).textContent ), $ = ( s ) => main.querySelector( s ), $$ = ( s ) => [ ...main.querySelectorAll( s ) ];
	const regler = $( 'input[type="range"]' ), feld = $( '.ausgang__feld' ), status = $( '[role="status"]' ), liste = $( '[data-liste]' ), mehr = $( '[data-mehr]' ), ZEIGEN = +mehr.dataset.mehr;
	const MONATE = 'Januar Februar März April Mai Juni Juli August September Oktober November Dezember'.split( ' ' ), WORT = 'null eins zwei drei vier fünf sechs sieben acht neun zehn elf zwölf'.split( ' ' );
	const WIE = [ 's', 'u', 'n' ], BAENDER = [ 'ist-p3', 'ist-p2', 'ist-p1', 'ist-0', 'ist-m1', 'ist-m2', 'ist-m3' ], GRENZEN = { m: [ 1, 89 ], wir: [ 0, 9 ], die: [ 0, 9 ] };
	const wort = ( n ) => WORT[ n ] ?? String( n ), gross = ( t ) => t[ 0 ].toUpperCase() + t.slice( 1 ), tsd = ( n ) => n.toLocaleString( 'de-DE' ), mal = ( n ) => n === 1 ? 'Einmal' : n > 12 ? `${ tsd( n ) }-\u2060mal` : `${ gross( wort( n ) ) }mal`;

	/* Ein Spiel: Tag, Gegner, Tore als Minute mal zwei, plus eins für Gladbach. */
	const spiele = d.spiele.map( ( [ tag, gegner, ...f ] ) => {
		const tore = f.map( ( t ) => [ t >> 1, t & 1 ] ), wir = tore.filter( ( t ) => t[ 1 ] ).length;
		return { tag: Math.abs( tag ), heim: tag > 0, gegner: d.gegner[ gegner ], tore, wir, die: tore.length - wir, wie: 1 - Math.sign( 2 * wir - tore.length ) };
	} );
	const wahl = { m: d.start[ 0 ], wir: d.start[ 1 ], die: d.start[ 2 ], ort: '', wie: -1 };
	let da = [];

	const stand = ( s, m ) => { let w = 0, g = 0; for ( const t of s.tore ) if ( t[ 0 ] <= m ) t[ 1 ] ? w++ : g++; return [ w, g ]; };
	const gegen = ( s ) => s.gegner[ s.heim ? 2 : 3 ], datum = ( s ) => `${ s.tag % 100 }.\u00a0${ MONATE[ Math.floor( s.tag / 100 ) % 100 - 1 ] }\u00a0${ Math.floor( s.tag / 10000 ) }`;
	const wann = ( m ) => m === 45 ? 'zur Pause' : `nach ${ m === 1 ? 'einer Minute' : `${ m } Minuten` }`;
	const adresse = ( s ) => {
		if ( ! d.zettel || ! s.gegner[ 1 ] ) return '';
		const jahr = Math.floor( s.tag / 10000 ) - ( s.tag % 10000 < 701 ? 1 : 0 );
		return `${ d.zettel }${ jahr }-${ String( ( jahr + 1 ) % 100 ).padStart( 2, '0' ) }/${ s.heim ? `gladbach-${ s.gegner[ 1 ] }` : `${ s.gegner[ 1 ] }-gladbach` }/`;
	};
	const satz = () => {
		const n = da.length, [ s, u, v ] = bilanz();
		if ( ! n ) return [ 'So stand es noch nie', `Ein ${ wahl.wir }:${ wahl.die } ${ wann( wahl.m ) } gab es ${ { h: 'zu Hause', a: 'auswärts' }[ wahl.ort ] ? `${ { h: 'zu Hause', a: 'auswärts' }[ wahl.ort ] } ` : '' }in keinem Ligaspiel seit 1965.` ];
		const titel = `${ mal( n ) } stand es so`, alle = n === 2 ? 'beide' : 'alle diese', letzter = da.find( ( x ) => x.wie === 0 ), zuletzt = ( x ) => `${ datum( x ) } ${ gegen( x ) }`;
		if ( n === 1 ) return [ titel, `Das war am ${ zuletzt( da[ 0 ] ) }. Gladbach hat ${ s ? 'gewonnen' : u ? 'unentschieden gespielt' : 'verloren' }.` ];
		if ( ! s ) return [ titel, u ? `Gewonnen hat Gladbach keins dieser Spiele, ${ wort( u ) } ${ u === 1 ? 'endete' : 'endeten' } unentschieden.` : `Gladbach hat ${ alle } Spiele verloren.` ];
		if ( s === n ) return [ titel, `Gladbach hat ${ alle } Spiele gewonnen, zuletzt am ${ zuletzt( letzter ) }.` ];
		const p = Math.round( 100 * s / n );
		return [ titel, `${ n < d.quote ? gross( wort( s ) ) : `${ p ? Math.min( 99, p ) : 'weniger als 1' } Prozent` } davon hat Gladbach ${ wahl.wir < wahl.die ? 'noch ' : '' }gewonnen, zuletzt am ${ zuletzt( letzter ) }.`, v ];
	};
	const bilanz = () => da.reduce( ( b, s ) => { b[ s.wie ]++; return b; }, [ 0, 0, 0 ] );

	/* Je Minute, wie viele der Spiele wie weit vorn oder hinten lagen. */
	const zaehlung = () => {
		const z = Array.from( { length: 91 }, () => [ 0, 0, 0, 0, 0, 0, 0 ] );
		for ( const s of da ) {
			let v = 0, i = 0;
			for ( let m = 0; m <= 90; m++ ) {
				while ( i < s.tore.length && s.tore[ i ][ 0 ] <= m ) v += s.tore[ i++ ][ 1 ] ? 1 : -1;
				z[ m ][ 3 - Math.max( -3, Math.min( 3, v ) ) ]++;
			}
		}
		return z;
	};
	const baender = ( z ) => BAENDER.map( ( k, i ) => {
		if ( ! z.some( ( x ) => x[ i ] ) ) return '';
		const oben = [], unten = [];
		z.forEach( ( x, m ) => { const o = x.slice( 0, i ).reduce( ( a, b ) => a + b, 0 ) / da.length * 100; oben.push( `${ m } ${ +o.toFixed( 1 ) }` ); unten.unshift( `${ m } ${ +( o + x[ i ] / da.length * 100 ).toFixed( 1 ) }` ); } );
		return `<path class="${ k }" d="M${ oben.join( 'L' ) }L${ unten.join( 'L' ) }z"/>`;
	} ).join( '' );

	const zeile = ( s ) => {
		let [ w, g ] = stand( s, wahl.m );
		const danach = s.tore.filter( ( t ) => t[ 0 ] > wahl.m ).map( ( t ) => { t[ 1 ] ? w++ : g++; return `${ w }:${ g } (${ t[ 0 ] }.)`; } );
		const li = document.createElement( 'li' ), b = document.createElement( 'b' ), p = document.createElement( 'p' ), klein = document.createElement( 'small' ), url = adresse( s ), a = document.createElement( url ? 'a' : 'span' );
		b.className = `ist-${ WIE[ s.wie ] }`; b.textContent = `${ s.wir }:${ s.die }`;
		a.textContent = gegen( s ); if ( url ) a.href = url;
		klein.textContent = `${ datum( s ) }, ${ danach.length ? `danach ${ danach.join( ', ' ) }` : 'danach kein Tor mehr' }`;
		p.append( a, klein ); li.append( b, p );
		return li;
	};
	const zeigeListe = () => {
		const n = bilanz(), teil = wahl.wie < 0 ? da : da.filter( ( s ) => s.wie === wahl.wie ), was = [ 'gewonnen', 'unentschieden', 'verloren' ][ wahl.wie ];
		$( '[data-listentitel]' ).textContent = ! da.length ? 'Kein Spiel' : was ? `${ tsd( teil.length ) } davon ${ was }` : da.length === 1 ? 'Dieses eine Spiel' : da.length === 2 ? 'Beide Spiele' : `Alle ${ da.length > 12 ? tsd( da.length ) : wort( da.length ) } Spiele`;
		liste.replaceChildren( ...teil.slice( 0, ZEIGEN ).map( zeile ) );
		mehr.hidden = teil.length <= ZEIGEN;
		mehr.textContent = `Alle ${ tsd( teil.length ) } zeigen`;
		$$( '[data-wie]' ).forEach( ( k ) => { k.setAttribute( 'aria-pressed', +k.dataset.wie === wahl.wie ); k.disabled = ! n[ +k.dataset.wie ]; } );
	};
	const zeige = () => {
		da = spiele.filter( ( s ) => ( ! wahl.ort || s.heim === ( wahl.ort === 'h' ) ) && ( ( [ w, g ] ) => w === wahl.wir && g === wahl.die )( stand( s, wahl.m ) ) );
		if ( wahl.wie >= 0 && ! da.some( ( s ) => s.wie === wahl.wie ) ) wahl.wie = -1;
		const [ titel, text ] = satz(), b = bilanz();
		$( '.ausgang__stand' ).textContent = `${ gross( wann( wahl.m ) ) } ${ wahl.wir }:${ wahl.die }${ { h: ', zu Hause', a: ', auswärts' }[ wahl.ort ] || '' }`;
		$( '#a-titel' ).textContent = titel;
		$( '.ausgang__satz' ).textContent = text;
		feld.style.setProperty( '--m', wahl.m );
		$( '.ausgang__strom svg' ).innerHTML = da.length ? baender( zaehlung() ) : '';
		$$( '.ausgang__zahlen b' ).forEach( ( e, i ) => { e.textContent = b[ i ]; } );
		$$( '[data-zeigt]' ).forEach( ( e ) => { e.textContent = wahl[ e.dataset.zeigt ]; } );
		/* Am Rand nicht disabled: Ein gesperrter Knopf verliert den Fokus. */
		$$( '[data-feld]' ).forEach( ( k ) => { const [ u, o ] = GRENZEN[ k.dataset.feld ], w = wahl[ k.dataset.feld ]; k.setAttribute( 'aria-disabled', +k.dataset.schritt < 0 ? w <= u : w >= o ); } );
		$$( '[data-ort]' ).forEach( ( k ) => k.setAttribute( 'aria-pressed', k.dataset.ort === wahl.ort ) );
		regler.value = wahl.m;
		regler.setAttribute( 'aria-valuetext', `${ wahl.m }. Minute, ${ wahl.wir }:${ wahl.die }: ${ titel }` );
		const enden = new Map();
		da.forEach( ( s ) => { const k = `${ s.wir }:${ s.die }`; enden.set( k, ( enden.get( k ) || 0 ) + 1 ); } );
		const tore = ( k ) => k.split( ':' ).reduce( ( x, y ) => x + +y, 0 ), reihe = [ ...enden ].sort( ( x, y ) => y[ 1 ] - x[ 1 ] || tore( x[ 0 ] ) - tore( y[ 0 ] ) || y[ 0 ].localeCompare( x[ 0 ], 'en', { numeric: true } ) ).slice( 0, 8 );
		$( '[data-enden]' ).innerHTML = reihe.map( ( [ k, n ] ) => { const [ w, g ] = k.split( ':' ); return `<li class="ist-${ WIE[ 1 - Math.sign( w - g ) ] }" style="--w:${ +( n / reihe[ 0 ][ 1 ] ).toFixed( 3 ) }"><b>${ k }</b><i aria-hidden="true"></i><span>${ n }-mal</span></li>`; } ).join( '' );
		zeigeListe();
	};

	const raute = () => `#${ wahl.m }-${ wahl.wir }-${ wahl.die }${ wahl.ort ? `-${ wahl.ort }` : '' }`, link = () => location.origin + location.pathname + location.search + raute();
	/* Erst merken und ansagen, wenn Ruhe ist: Safari lässt nur 100 Adresswechsel in 30 Sekunden zu. */
	let merker = 0;
	const setze = ( neu, sagen = true ) => {
		Object.assign( wahl, neu );
		zeige();
		clearTimeout( merker );
		status.textContent = '';
		merker = setTimeout( () => {
			history.replaceState( { eigen: 1 }, '', raute() );
			if ( sagen ) { const s = document.createElement( 'span' ); s.className = 'screen-reader-text'; s.textContent = `${ $( '.ausgang__stand' ).textContent }: ${ $( '#a-titel' ).textContent }. ${ $( '.ausgang__satz' ).textContent }`; status.replaceChildren( s ); }
		}, 400 );
	};
	const ausAdresse = () => {
		const x = /^#(\d{1,2})-(\d)-(\d)(?:-([ha]))?$/.exec( location.hash );
		if ( ! x || +x[ 1 ] < 1 || +x[ 1 ] > 89 ) return false;
		Object.assign( wahl, { m: +x[ 1 ], wir: +x[ 2 ], die: +x[ 3 ], ort: x[ 4 ] || '', wie: -1 } );
		zeige();
		return true;
	};

	/* Auf dem Handy stehen die Beispiele unter dem Bild. Wer eins antippt, soll die Antwort auch sehen. */
	const nachOben = () => {
		const buehne = $( '.ausgang__buehne' );
		if ( $( '#a-titel' ).getBoundingClientRect().top < 80 ) buehne.scrollIntoView( { behavior: matchMedia( '(prefers-reduced-motion:reduce)' ).matches ? 'auto' : 'smooth', block: 'start' } );
	};
	regler.addEventListener( 'input', () => setze( { m: +regler.value }, false ) );
	main.addEventListener( 'click', ( e ) => {
		const k = e.target.closest( 'button' );
		if ( ! k ) return;
		const t = k.dataset;
		if ( t.feld ) { const [ u, o ] = GRENZEN[ t.feld ]; setze( { [ t.feld ]: Math.max( u, Math.min( o, wahl[ t.feld ] + +t.schritt ) ) } ); }
		else if ( 'ort' in t ) setze( { ort: t.ort } );
		else if ( t.stand ) { const [ m, wir, die ] = t.stand.split( '-' ).map( Number ); setze( { m, wir, die, wie: -1 } ); nachOben(); }
		else if ( 'wie' in t ) { wahl.wie = wahl.wie === +t.wie ? -1 : +t.wie; zeigeListe(); }
		else if ( 'link' in t ) ( navigator.clipboard?.writeText( link() ) ?? Promise.reject() ).then( () => { status.textContent = 'Der Link ist kopiert.'; }, () => { status.textContent = link(); } );
		else if ( 'bild' in t ) bild();
		else if ( 'mehr' in t ) {
			/* Der Knopf verschwindet, also geht der Fokus zum ersten neuen Spiel. */
			const neu = ( wahl.wie < 0 ? da : da.filter( ( s ) => s.wie === wahl.wie ) ).slice( ZEIGEN ).map( zeile );
			liste.append( ...neu );
			mehr.hidden = true;
			neu[ 0 ].querySelector( 'a' )?.focus( { preventScroll: true } );
		}
	} );
	addEventListener( 'hashchange', ausAdresse );

	const bild = async () => {
		const [ titel, text ] = satz(), b = bilanz();
		const ging = await window.dctBild?.( {
			ueber: `${ gross( wann( wahl.m ) ) }${ { h: ', zu Hause', a: ', auswärts' }[ wahl.ort ] || '' }`, zahl: `${ wahl.wir }:${ wahl.die }`, satz: da.length ? `${ titel }: ${ b[ 0 ] } gewonnen, ${ b[ 1 ] } unentschieden, ${ b[ 2 ] } verloren` : titel,
			text: `${ gross( wann( wahl.m ) ) } ${ wahl.wir }:${ wahl.die }? ${ titel }. ${ text }`, url: link(), datei: `wie-ging-das-aus-${ wahl.m }-${ wahl.wir }-${ wahl.die }`, farbe: wahl.wir > wahl.die ? undefined : '#c3cdc6', grafikHoehe: da.length ? 330 : 0,
			alt: `Wie Gladbachs Ligaspiele bis zu diesem Stand liefen und wie sie weitergingen. ${ text }`,
			grafik: ( c, br, h ) => {
				const z = zaehlung(), hoch = h - 44, x = ( m ) => m / 90 * br, farben = BAENDER.map( ( k ) => getComputedStyle( kopf ).getPropertyValue( `--${ k.slice( 4 ) }` ).trim() );
				farben.forEach( ( f, i ) => {
					c.fillStyle = f; c.beginPath();
					const o = z.map( ( y ) => y.slice( 0, i ).reduce( ( p, q ) => p + q, 0 ) / da.length * hoch );
					o.forEach( ( y, m ) => c.lineTo( x( m ), y ) );
					for ( let m = 90; m >= 0; m-- ) c.lineTo( x( m ), o[ m ] + z[ m ][ i ] / da.length * hoch );
					c.fill();
				} );
				c.fillStyle = '#fff'; c.fillRect( x( wahl.m ) - 3, 0, 6, hoch );
				c.font = '500 26px Instrument'; c.textBaseline = 'alphabetic'; c.fillStyle = '#dbe3de';
				c.textAlign = 'left'; c.fillText( 'Anpfiff', 0, h - 4 ); c.textAlign = 'right'; c.fillText( 'Abpfiff', br, h - 4 ); c.textAlign = 'left';
			},
		} );
		if ( ! ging ) status.textContent = 'Das Bild ließ sich in deinem Browser nicht erstellen. Der Link funktioniert.';
	};

	if ( ! ausAdresse() ) zeige();
	main.classList.add( 'ist-bereit' );
} )();
