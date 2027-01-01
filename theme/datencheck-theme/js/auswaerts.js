/* „Auswärts“: Karte aller Reisen. Alles ist in Kilometern von Mönchengladbach aus angegeben, deshalb ist jeder Ausschnitt nur eine andere Lupe. */
( () => {
	const main = document.querySelector( '.reise' ), d = JSON.parse( document.getElementById( 'r-daten' )?.textContent || 'null' ), rahmen = main?.querySelector( '.reise__karte' );
	if ( ! rahmen || ! d ) return;
	const $ = ( s ) => main.querySelector( s ), bis = $( '#r-bis' ), wahl = $( '#r-ort' ), knopf = $( '.reise__lauf button' ), anzeige = $( '.reise__stand' ), blicke = [ ...main.querySelectorAll( '[name="r-blick"]' ) ];
	const ruhig = matchMedia( '(prefers-reduced-motion:reduce)' ), MONATE = 'Januar Februar März April Mai Juni Juli August September Oktober November Dezember'.split( ' ' );
	const WETT = [ '', 'zweite Liga', 'DFB-Pokal', 'Europapokal' ], zahl = ( n ) => Math.round( n ).toLocaleString( 'de-DE' );
	const el = ( n, k, t ) => { const e = document.createElement( n ); if ( k ) e.className = k; if ( t !== undefined ) e.textContent = t; return e; };
	/* Ausschnitte: links, oben, rechts, unten in Kilometern und der Abstand der Ringe. */
	const BLICK = { nah: [ -22, -66, 122, 62, 25 ], land: [ -52, -436, 606, 436, 100 ], europa: [ -1960, -1640, 2330, 2020, 500 ] };
	const orte = d.orte.map( ( [ name, x, y, inland ], i ) => ( { i, name, x, y, inland, km: Math.hypot( x, y ), spiele: [], n: 0, art: 1 } ) );
	d.reisen.forEach( ( r ) => orte[ r[ 2 ] ].spiele.push( r ) );
	const bild = el( 'canvas' ), stift = bild.getContext( '2d' ), erste = +bis.min, letzte = +bis.max;
	let land = null, blick = 'land', sicht = [ ...BLICK.land ], breite = 0, hoehe = 0, dichte = 1, gewaehlt = -1, zeigt = -1, saison = letzte, lauf = 0, takt = 0, farben = {}, belegt = [], anteil = 1, schilder = 1;

	const art = ( r ) => ( r[ 4 ] > r[ 5 ] ? 0 : r[ 4 ] === r[ 5 ] ? 1 : 2 );
	const stand = () => {
		orte.forEach( ( o ) => {
			const b = [ 0, 0, 0 ];
			o.spiele.forEach( ( r ) => r[ 0 ] <= saison && b[ art( r ) ]++ );
			o.b = b;
			o.n = b[ 0 ] + b[ 1 ] + b[ 2 ];
			o.art = b[ 0 ] > b[ 2 ] ? 0 : b[ 0 ] === b[ 2 ] ? 1 : 2;
		} );
	};
	const wort = ( j ) => `${ j }/${ String( j + 1 ).slice( 2 ) }`;

	/* ---------- Zeichnen ---------- */
	const messen = () => {
		const r = rahmen.getBoundingClientRect(), s = getComputedStyle( main );
		dichte = Math.min( 3, devicePixelRatio || 1 );
		breite = r.width;
		hoehe = r.height;
		bild.width = Math.round( breite * dichte );
		bild.height = Math.round( hoehe * dichte );
		farben = { art: [ '--gruen-hell', '--d-remis', '--d-nieder' ].map( ( f ) => s.getPropertyValue( f ).trim() ), schrift: s.fontFamily };
	};
	const lupe = () => { const [ l, o, r, u ] = sicht, k = Math.min( breite / ( r - l ), hoehe / ( u - o ) ); return [ k, breite / 2 - k * ( l + r ) / 2, hoehe / 2 - k * ( o + u ) / 2 ]; };
	const gross = ( o, k ) => ( o.n ? ( 2.2 + Math.sqrt( o.n ) * ( breite > 600 ? 1.55 : 1.2 ) ) * ( k > 2 ? 1.35 : k < .2 ? .8 : 1 ) : 0 );
	const strahlen = ( liste, farbe, dick, teil = 1 ) => {
		const [ k, dx, dy ] = lupe();
		stift.strokeStyle = farbe;
		liste.forEach( ( o ) => {
			stift.lineWidth = dick( o );
			stift.beginPath();
			stift.moveTo( dx, dy );
			stift.lineTo( dx + o.x * k * teil, dy + o.y * k * teil );
			stift.stroke();
		} );
	};
	const male = () => {
		const [ k, dx, dy ] = lupe(), ring = BLICK[ blick ][ 4 ];
		stift.setTransform( dichte, 0, 0, dichte, 0, 0 );
		stift.clearRect( 0, 0, breite, hoehe );
		if ( land ) {
			stift.save();
			stift.translate( dx, dy );
			stift.scale( k, k );
			stift.lineJoin = 'round';
			stift.lineWidth = 1 / k;
			stift.strokeStyle = '#0a1210';
			stift.fillStyle = '#121d18';
			stift.fill( land[ 1 ] );
			stift.stroke( land[ 1 ] );
			stift.fillStyle = '#1e2f27';
			stift.fill( land[ 0 ] );
			stift.stroke( land[ 0 ] );
			stift.restore();
		}
		belegt = anzeige.hidden ? [] : [ [ 0, 0, anzeige.offsetLeft + anzeige.offsetWidth + 8, anzeige.offsetTop + anzeige.offsetHeight + 4 ] ];
		/* Ringe: Von der Mitte aus stimmt jede Entfernung. */
		stift.strokeStyle = 'rgba(255,255,255,.13)';
		stift.fillStyle = '#9fb0a7';
		stift.lineWidth = 1;
		stift.font = `500 12px ${ farben.schrift }`;
		stift.textAlign = 'center';
		for ( let r = ring; r * k < Math.hypot( breite, hoehe ); r += ring ) {
			stift.beginPath();
			stift.arc( dx, dy, r * k, 0, 7 );
			stift.stroke();
			/* Die Zahl steht am Ring genau im Norden, dort liegen kaum Orte. */
			const y = dy - r * k;
			const t = `${ zahl( r ) } km`, w = stift.measureText( t ).width + 8, x = Math.max( w / 2, dx );
			if ( schilder && y > 14 && dx > 0 && ! belegt.some( ( b ) => x - w / 2 < b[ 2 ] && y - 9 < b[ 3 ] ) ) { belegt.push( [ x - w / 2, y - 9, x + w / 2, y + 9 ] ); stift.globalAlpha = schilder; stift.lineWidth = 4; stift.lineJoin = 'round'; stift.save(); stift.strokeStyle = '#121d18'; stift.strokeText( t, x, y + 4 ); stift.restore(); stift.fillText( t, x, y + 4 ); stift.lineWidth = stift.globalAlpha = 1; }
		}
		const da = orte.filter( ( o ) => o.n ), spielt = !! takt, jetzt = spielt ? -1 : zeigt >= 0 ? zeigt : gewaehlt;
		strahlen( da, `rgba(240,243,239,${ spielt ? .1 : .17 })`, ( o ) => Math.min( 5, .5 + o.n * ( breite > 600 ? .06 : .045 ) ) );
		if ( spielt ) {
			/* Beim Abspielen leuchten die Fahrten der Saison auf, in der Farbe des Ergebnisses. */
			orte.forEach( ( o ) => { const r = o.spiele.filter( ( x ) => x[ 0 ] === saison ); if ( r.length ) strahlen( [ o ], [ '#46c983', '#c9d2cc', '#8d9a92' ][ art( r[ r.length - 1 ] ) ], () => 2, anteil ); } );
		}
		da.sort( ( a, b ) => b.n - a.n ).forEach( ( o ) => {
			const x = dx + o.x * k, y = dy + o.y * k, r = gross( o, k );
			stift.beginPath();
			stift.arc( x, y, r, 0, 7 );
			stift.fillStyle = farben.art[ o.art ];
			stift.fill();
			stift.lineWidth = 1;
			stift.strokeStyle = o.art === 2 ? '#a9b8b0' : '#0a1210';
			stift.stroke();
		} );
		if ( jetzt >= 0 && orte[ jetzt ].n ) {
			const o = orte[ jetzt ];
			strahlen( [ o ], '#fff', () => 2.5 );
			stift.beginPath();
			stift.arc( dx + o.x * k, dy + o.y * k, gross( o, k ) + 3, 0, 7 );
			stift.fillStyle = farben.art[ o.art ];
			stift.fill();
			stift.lineWidth = 3;
			stift.strokeStyle = '#fff';
			stift.stroke();
		}
		stift.beginPath();
		stift.arc( dx, dy, 5, 0, 7 );
		stift.fillStyle = '#fff';
		stift.fill();
		if ( schilder ) namen( da, k, dx, dy, jetzt );
	};
	/* Namen nur, wo Platz ist: die größten Orte zuerst, keiner überdeckt einen anderen. */
	const namen = ( da, k, dx, dy, jetzt ) => {
		const px = breite > 600 ? 15 : 13, kaesten = da.map( ( o ) => { const r = gross( o, k ), x = dx + o.x * k, y = dy + o.y * k; return [ x - r, y - r, x + r, y + r, o.i ]; } );
		const frei = ( [ l, o, r, u ], i ) => l > 2 && r < breite - 2 && o > 2 && u < hoehe - 2 && ! belegt.some( ( b ) => l < b[ 2 ] && r > b[ 0 ] && o < b[ 3 ] && u > b[ 1 ] ) && ! kaesten.some( ( b ) => b[ 4 ] !== i && l < b[ 2 ] - 1 && r > b[ 0 ] + 1 && o < b[ 3 ] - 1 && u > b[ 1 ] + 1 );
		stift.globalAlpha = schilder;
		stift.textAlign = 'left';
		const setze = ( name, x, y, r, i, fett, immer ) => {
			stift.font = `${ fett ? 700 : 500 } ${ px }px ${ farben.schrift }`;
			const w = stift.measureText( name ).width, h = px * 1.15;
			const plaetze = [ [ x + r + 4, y - h / 2 ], [ x - r - 4 - w, y - h / 2 ], [ x - w / 2, y - r - h - 2 ], [ x - w / 2, y + r + 2 ] ];
			let p = plaetze.find( ( [ l, o ] ) => frei( [ l - 1, o, l + w + 1, o + h ], i ) );
			if ( ! p && immer ) p = [ Math.min( breite - w - 3, Math.max( 3, plaetze[ 0 ][ 0 ] + w > breite ? plaetze[ 1 ][ 0 ] : plaetze[ 0 ][ 0 ] ) ), plaetze[ 0 ][ 1 ] ];
			if ( ! p ) return;
			belegt.push( [ p[ 0 ] - 3, p[ 1 ] - 1, p[ 0 ] + w + 3, p[ 1 ] + h + 1 ] );
			stift.lineWidth = 4;
			stift.lineJoin = 'round';
			stift.strokeStyle = 'rgba(10,18,16,.85)';
			stift.strokeText( name, p[ 0 ], p[ 1 ] + px * .92 );
			stift.fillStyle = '#fff';
			stift.fillText( name, p[ 0 ], p[ 1 ] + px * .92 );
		};
		if ( jetzt >= 0 && orte[ jetzt ].n ) { const o = orte[ jetzt ]; setze( o.name, dx + o.x * k, dy + o.y * k, gross( o, k ) + 4, o.i, true, true ); }
		setze( 'Gladbach', dx, dy, 5, -1, true, true );
		const ab = blick === 'land' ? ( breite > 600 ? 1 : 4 ) : 1;
		da.forEach( ( o ) => { if ( o.i !== jetzt && o.n >= ab && ! ( blick === 'europa' && o.inland ) ) setze( o.name, dx + o.x * k, dy + o.y * k, gross( o, k ), o.i, false ); } );
		stift.globalAlpha = 1;
	};

	/* ---------- Ausschnitt wechseln ---------- */
	const schaue = ( neu, sofort ) => {
		blick = neu;
		blicke.forEach( ( b ) => { b.checked = b.value === neu; } );
		const von = [ ...sicht ], nach = BLICK[ neu ], start = performance.now();
		cancelAnimationFrame( lauf );
		if ( sofort || ruhig.matches ) { sicht = nach.slice( 0, 4 ); schilder = 1; male(); return; }
		const b1 = von[ 2 ] - von[ 0 ], b2 = nach[ 2 ] - nach[ 0 ];
		const schritt = ( t ) => {
			const p = Math.min( 1, ( t - start ) / 900 ), e = p < .5 ? 4 * p ** 3 : 1 - ( -2 * p + 2 ) ** 3 / 2;
			/* Die Größe wächst gleichmäßig in Stufen, sonst rast das Bild beim Aufziehen. */
			const g = b1 * ( b2 / b1 ) ** e, q = Math.abs( b2 - b1 ) < 1 ? e : ( g - b1 ) / ( b2 - b1 );
			sicht = von.map( ( v, i ) => v + ( nach[ i ] - v ) * q );
			schilder = p < .8 ? 0 : ( p - .8 ) * 5;
			male();
			if ( p < 1 ) lauf = requestAnimationFrame( schritt );
		};
		lauf = requestAnimationFrame( schritt );
	};

	/* ---------- Tafel ---------- */
	const summe = () => {
		let n = 0, km = 0;
		orte.forEach( ( o ) => { n += o.n; km += 2 * o.n * o.km; } );
		anzeige.hidden = ! takt && saison === letzte;
		/* Nur anfassen, wenn sich etwas ändert: Wird die Schrift unter dem Finger ersetzt, verschluckt Safari den Klick. */
		const aufschrift = takt ? 'Anhalten' : saison === letzte ? 'Ab 1965 abspielen' : 'Weiter';
		if ( knopf.textContent !== aufschrift ) knopf.textContent = aufschrift;
		anzeige.firstChild.textContent = wort( saison );
		anzeige.lastChild.textContent = `${ zahl( km ) } km`;
		bis.style.setProperty( '--teil', ( saison - erste ) / ( letzte - erste ) );
		bis.setAttribute( 'aria-valuetext', `${ wort( saison ) }, bis dahin ${ zahl( n ) } Spiele und ${ zahl( km ) } Kilometer` );
	};
	const tag = ( t ) => ( t > 999999 ? `${ t % 100 }.\u00a0${ MONATE[ Math.floor( t / 100 ) % 100 - 1 ] } ${ Math.floor( t / 10000 ) }` : `${ MONATE[ t % 100 - 1 ] } ${ Math.floor( t / 100 ) }` );
	const karte = () => {
		const kasten = $( '.reise__ort' ), o = orte[ gewaehlt ];
		kasten.replaceChildren();
		wahl.value = o ? o.i : '';
		if ( ! o ) return;
		const alle = o.spiele, b = [ 0, 0, 0 ];
		alle.forEach( ( r ) => b[ art( r ) ]++ );
		const kopf = el( 'h2', '', o.name ), balken = el( 'p', 'reise__bilanz' );
		[ [ 's', b[ 0 ] ], [ 'u', b[ 1 ] ], [ 'n', b[ 2 ] ] ].forEach( ( [ k, n ] ) => { if ( n ) { const i = el( 'i', `ist-${ k }`, n ); i.style.flexGrow = n; balken.append( i ); } } );
		const mehr = ( n, e, m ) => `${ n } ${ n === 1 ? e : m }`;
		kasten.append( kopf, el( 'p', 'reise__weg', `${ zahl( o.km ) } km, ${ mehr( alle.length, 'Spiel', 'Spiele' ) }` ), balken, el( 'p', 'screen-reader-text', `${ mehr( b[ 0 ], 'Sieg', 'Siege' ) }, ${ b[ 1 ] } Remis, ${ mehr( b[ 2 ], 'Niederlage', 'Niederlagen' ) }` ) );
		const liste = el( 'ul' );
		alle.slice( -3 ).reverse().forEach( ( r ) => {
			const li = el( 'li', `ist-${ 'sun'[ art( r ) ] }` ), zusatz = [ WETT[ r[ 6 ] ], r[ 8 ] && `${ r[ 8 ] } im Elfmeterschießen`, r[ 7 ] && 'auf neutralem Platz' ].filter( Boolean ).join( ', ' );
			li.append( el( 'b', '', `${ r[ 4 ] }:${ r[ 5 ] }` ), el( 'span', '', `${ d.gegner[ r[ 3 ] ][ 0 ] }, ${ tag( r[ 1 ] ) }${ zusatz ? `, ${ zusatz }` : '' }` ) );
			liste.append( li );
		} );
		kasten.append( el( 'h3', '', alle.length > 3 ? 'Zuletzt' : alle.length > 1 ? 'Alle Spiele' : 'Das eine Spiel' ), liste );
		balken.setAttribute( 'aria-hidden', 'true' ); /* Die Zahlen stehen ausgeschrieben dahinter. */
		const wege = [ ...new Set( alle.map( ( r ) => r[ 3 ] ) ) ].map( ( g ) => d.gegner[ g ] ).filter( ( g, i, l ) => g[ 1 ] && l.findIndex( ( x ) => x[ 1 ] === g[ 1 ] ) === i );
		if ( wege.length ) {
			const p = el( 'p', 'reise__wege' );
			wege.forEach( ( g ) => { const a = el( 'a', 'pfeil', wege.length > 1 ? g[ 0 ] : `Alle Duelle mit ${ g[ 0 ] === 'HSV' ? 'dem HSV' : g[ 0 ] }` ); a.href = g[ 1 ]; p.append( a ); } );
			if ( wege.length > 1 ) kasten.append( el( 'h3', '', 'Alle Duelle' ) );
			kasten.append( p );
		}
	};
	/* Das Stadion in der gewählten Stadt. Die Unterschrift kommt fertig vom Server. */
	const foto = ( f ) => {
		const rahmen = $( '.reise__foto' );
		rahmen.hidden = ! f;
		rahmen.replaceChildren();
		if ( ! f ) return;
		const img = el( 'img' ), text = el( 'figcaption', 'bildtext' );
		img.alt = f[ 2 ];
		img.sizes = '(min-width: 60rem) 28rem, (min-width: 34rem) 34rem, 92vw';
		if ( f[ 1 ] ) img.srcset = `${ f[ 0 ] } 640w, ${ f[ 1 ] } 1280w`;
		img.src = f[ 0 ];
		text.innerHTML = f[ 3 ];
		rahmen.append( img, text );
	};
	const waehle = ( i, zoom ) => {
		gewaehlt = i;
		const o = orte[ i ];
		foto( o && d.bilder[ o.name ] );
		if ( o && zoom && ( o.inland ? blick === 'europa' || ( blick === 'nah' && ( o.x > 122 || Math.abs( o.y ) > 66 ) ) : blick !== 'europa' ) ) schaue( o.inland ? 'land' : 'europa' );
		if ( o && ! o.n ) { saison = letzte; bis.value = letzte; stand(); summe(); }
		karte();
		male();
	};
	const treffer = ( e ) => {
		const r = bild.getBoundingClientRect(), x = e.clientX - r.left, y = e.clientY - r.top, [ k, dx, dy ] = lupe();
		let beste = -1, nah = e.pointerType === 'mouse' ? 14 : 26;
		orte.forEach( ( o ) => { if ( ! o.n ) return; const a = Math.max( 0, Math.hypot( dx + o.x * k - x, dy + o.y * k - y ) - gross( o, k ) * .7 ); if ( a < nah ) { nah = a; beste = o.i; } } );
		return beste;
	};

	/* ---------- Abspielen ---------- */
	const halt = () => { clearTimeout( takt ); takt = 0; anteil = 1; schilder = 1; summe(); male(); };
	const zeige = ( j ) => { saison = j; bis.value = j; stand(); summe(); };
	const spiele = () => {
		if ( takt ) { halt(); return; }
		if ( saison >= letzte ) zeige( erste );
		if ( rahmen.getBoundingClientRect().top < 60 ) rahmen.scrollIntoView( { block: 'center', behavior: ruhig.matches ? 'auto' : 'smooth' } );
		const weiter = () => {
			if ( ! document.contains( bild ) || document.hidden ) { halt(); return; }
			const start = performance.now(), dauer = 330;
			takt = setTimeout( () => { if ( saison >= letzte ) { halt(); return; } zeige( saison + 1 ); weiter(); }, dauer );
			if ( ruhig.matches ) { male(); return; }
			const zug = ( t ) => { if ( ! takt ) return; anteil = Math.min( 1, ( t - start ) / ( dauer * .7 ) ); male(); if ( anteil < 1 ) requestAnimationFrame( zug ); };
			requestAnimationFrame( zug );
		};
		weiter();
	};

	fetch( main.dataset.karte ).then( ( r ) => r.json() ).then( ( k ) => {
		const pfad = ( ringe ) => { const p = new Path2D(); ringe.forEach( ( r ) => { let x = r[ 0 ], y = r[ 1 ]; p.moveTo( x, y ); for ( let i = 2; i < r.length; i += 2 ) p.lineTo( x += r[ i ], y += r[ i + 1 ] ); p.closePath(); } ); return p; };
		land = [ pfad( k.land.DE ), pfad( k.land.andere ) ];
		stand();
		summe();
		const gruppen = [ el( 'optgroup' ), el( 'optgroup' ) ];
		gruppen[ 0 ].label = 'Deutschland';
		gruppen[ 1 ].label = 'Europa';
		[ ...orte ].sort( ( a, b ) => a.name.localeCompare( b.name, 'de' ) ).forEach( ( o ) => { const e = el( 'option', '', `${ o.name } (${ o.spiele.length })` ); e.value = o.i; gruppen[ o.inland ? 0 : 1 ].append( e ); } );
		wahl.append( ...gruppen );
		bild.setAttribute( 'role', 'img' );
		bild.setAttribute( 'aria-label', `Karte mit ${ orte.length } Orten, in denen Gladbach seit 1965 gespielt hat. Jeden Ort gibt es auch in der Auswahl „Ort“.` );
		rahmen.querySelector( 'svg' )?.remove();
		rahmen.prepend( bild );
		$( '.reise__blick' ).hidden = $( '.reise__lauf' ).hidden = $( '.reise__tafel' ).hidden = false;
		main.classList.add( 'ist-bereit' );
		messen();
		waehle( orte.findIndex( ( o ) => o.name === 'Köln' ) );
		blicke.forEach( ( b ) => b.addEventListener( 'change', () => { halt(); schaue( b.value ); } ) );
		wahl.addEventListener( 'change', () => waehle( wahl.value === '' ? -1 : +wahl.value, true ) );
		bis.addEventListener( 'input', () => { if ( takt ) halt(); zeige( +bis.value ); male(); } );
		knopf.addEventListener( 'click', spiele );
		bild.addEventListener( 'click', ( e ) => { const t = treffer( e ); if ( t >= 0 ) waehle( t ); } );
		bild.addEventListener( 'pointermove', ( e ) => { if ( e.pointerType !== 'mouse' || takt ) return; const t = treffer( e ); bild.style.cursor = t >= 0 ? 'pointer' : ''; if ( t !== zeigt ) { zeigt = t; male(); } } );
		bild.addEventListener( 'pointerleave', () => { if ( zeigt >= 0 ) { zeigt = -1; male(); } } );
		new ResizeObserver( () => { messen(); male(); } ).observe( rahmen );
		document.fonts?.ready.then( male );
	} ).catch( () => {} );
} )();
