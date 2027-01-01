/* Seite „Deine Elf“: Formation wählen, elf Plätze besetzen, als Bild oder Link teilen. Die Aufstellung steht nur in der Adresse, gespeichert wird nichts. */
( () => {
	const seite = document.querySelector( '[data-elf]' );
	if ( ! seite ) return;
	const d = JSON.parse( seite.dataset.elf ), $ = ( s ) => seite.querySelector( s ), $$ = ( s ) => [ ...seite.querySelectorAll( s ) ];
	const leute = new Map( $$( '.elf__kader li' ).map( ( li ) => [ +li.dataset.nr, { nr: +li.dataset.nr, kurz: li.dataset.kurz, name: li.querySelector( 'span' ).textContent, pos: li.dataset.pos.split( ' ' ), bild: li.dataset.kopf || '' } ] ) );
	if ( leute.size < 11 ) return;
	const knoepfe = $$( '[data-formation]' ), feld = $( '.elf__feld ol' ), wahl = $( '.elf__wahl' ), fertig = $( '.elf__fertig' ), wer = $( '#elf-wer' ), mehr = $( 'details' );
	let form = Object.keys( d.formationen )[ 0 ], elf = Array( 11 ).fill( 0 ), platz = 0, fremd = false, fehlt = 0, fuer = '', vorhin = null;
	const plaene = {};

	const plaetze = () => d.formationen[ form ], wort = ( i ) => {
		// Zwei Zehner oder drei Innenverteidiger: links, in der Mitte oder rechts.
		const [ kurz, x ] = plaetze()[ i ], reihe = plaetze().filter( ( p ) => p[ 0 ] === kurz ).map( ( p ) => p[ 1 ] ).sort( ( a, b ) => a - b ), n = reihe.indexOf( x );
		return d.plaetze[ kurz ][ 0 ] + ( reihe.length < 2 ? '' : n === 0 ? ', links' : n === reihe.length - 1 ? ', rechts' : ', Mitte' );
	}, voll = () => elf.every( Boolean );
	/* Je kleiner, desto besser passt der Spieler: seine erste Position zählt mehr als seine dritte. */
	const passt = ( p, kurz ) => Math.min( ...d.plaetze[ kurz ][ 1 ].map( ( q, i ) => p.pos.includes( q ) ? p.pos.indexOf( q ) * 2 + i : 99 ) );

	/* Adresse: #4-2-3-1_33.22.6.…_Bayern mit Rückennummern und Gegner, 0 heißt frei */
	const lesen = () => {
		const m = decodeURIComponent( location.hash ).match( /^#([\d-]+)_([\d.]+)(?:_(.+))?$/ );
		if ( ! m || ! d.formationen[ m[ 1 ] ] ) return false;
		const da = new Set(), nummern = m[ 2 ].split( '.' ).map( Number );
		fehlt = nummern.filter( ( n ) => n && ! leute.has( n ) ).length;
		fuer = d.alle.includes( m[ 3 ] ) ? m[ 3 ] : '';
		form = m[ 1 ];
		elf = Array.from( { length: 11 }, ( _, i ) => { const n = nummern[ i ] || 0, gut = leute.has( n ) && ! da.has( n ); da.add( n ); return gut ? n : 0; } );
		return elf.some( Boolean );
	};
	const anker = () => elf.some( Boolean ) ? `#${ form }_${ elf.join( '.' ) }${ d.gegner ? '_' + encodeURIComponent( d.gegner ) : '' }` : '';
	/* Wer selbst aufstellt, hinterlässt das im Verlauf. Fehlt der Vermerk, kam die Elf mit einem Link. */
	const merken = () => history.replaceState( { eigen: 1 }, '', location.pathname + location.search + anker() );

	/* Das Feld */
	feld.innerHTML = elf.map( ( _, i ) => `<li><button type="button" data-platz="${ i }"><img alt="" width="160" height="160" hidden><i aria-hidden="true"></i><b aria-hidden="true"></b><span class="screen-reader-text"></span></button></li>` ).join( '' );
	const punkte = [ ...feld.children ];
	const zeichne = () => {
		knoepfe.forEach( ( k ) => k.setAttribute( 'aria-pressed', k.dataset.formation === form ) );
		punkte.forEach( ( li, i ) => {
			const [ kurz, x, y ] = plaetze()[ i ], p = leute.get( elf[ i ] ), k = li.firstChild;
			li.style.cssText = `--x:${ x }%;--y:${ y }%`;
			li.className = ( p ? 'ist-da' : 'ist-frei' ) + ( p?.bild ? ' hat-bild' : '' ) + ( i === platz ? ' ist-dran' : '' );
			k.children[ 0 ].hidden = ! p?.bild;
			if ( p?.bild ) k.children[ 0 ].src = p.bild; else k.children[ 0 ].removeAttribute( 'src' );
			k.children[ 1 ].textContent = p ? p.nr : kurz;
			k.children[ 2 ].textContent = p ? p.kurz : '';
			k.children[ 3 ].textContent = `${ p ? p.name : 'Noch frei' }, ${ wort( i ) }`;
			k.setAttribute( 'aria-pressed', i === platz );
		} );
	};

	/* Die Auswahl zum Platz */
	const zeile = ( p ) => {
		const i = elf.indexOf( p.nr ), hier = i === platz;
		return `<li><button type="button" data-wer="${ p.nr }"${ hier ? ' aria-pressed="true"' : '' }><b${ p.bild ? ` class="hat-bild"><img src="${ p.bild }" alt="" width="160" height="160" loading="lazy" decoding="async"><span>${ p.nr }</span>` : `>${ p.nr }` }</b><span>${ p.name }${ i < 0 ? '' : `<small>${ hier ? 'wieder rausnehmen' : 'schon aufgestellt' }</small>` }</span></button></li>`;
	};
	const auswahl = () => {
		// Wer gerade jemanden tauscht, braucht die Knöpfe zum Teilen nicht.
		fertig.hidden = ! voll() || platz >= 0;
		$( '[data-doch]' ).hidden = ! voll();
		$( '[data-zurueck]' ).hidden = ! vorhin || elf.some( Boolean );
		$( '#elf-steht' ).textContent = fremd ? 'Diese Elf hat dir jemand geschickt' : 'Deine Elf steht';
		$( '.elf__fertig p' ).textContent = fremd ? `${ fuer && fuer !== d.gegner ? `Sie war für das Spiel gegen ${ fuer } gedacht. ` : '' }Einverstanden? Sonst stell deine eigene auf.` : 'Tausche noch jemanden aus oder zeig sie den anderen.';
		$( '[data-neu]' ).textContent = fremd ? 'Meine Elf aufstellen' : 'Neu anfangen';
		$( '[data-neu]' ).classList.toggle( 'knopf', fremd );
		$$( '.elf__fertig :is([data-bild], [data-link])' ).forEach( ( k ) => { k.hidden = fremd; } );
		wahl.hidden = platz < 0;
		$( '[data-luecke]' ).hidden = ! fehlt;
		$( '[data-luecke]' ).textContent = fehlt ? `Diese Elf hat dir jemand geschickt. ${ [ '', 'Einer', 'Zwei', 'Drei' ][ fehlt ] || fehlt } davon ${ fehlt === 1 ? 'ist' : 'sind' } nicht mehr im Kader.` : '';
		if ( platz < 0 ) return;
		// Wer schon auf einem anderen Platz steht, kommt ans Ende.
		const weg = ( [ p ] ) => elf.includes( p.nr ) && elf[ platz ] !== p.nr;
		const kurz = plaetze()[ platz ][ 0 ], alle = [ ...leute.values() ].map( ( p ) => [ p, passt( p, kurz ) ] ).sort( ( a, b ) => weg( a ) - weg( b ) || a[ 1 ] - b[ 1 ] || a[ 0 ].nr - b[ 0 ].nr );
		const gut = alle.filter( ( [ , n ] ) => n < 99 ), rest = alle.filter( ( [ , n ] ) => n === 99 );
		wer.textContent = `Wer spielt ${ wort( platz ) }?`;
		$( '[data-passend]' ).innerHTML = gut.map( ( [ p ] ) => zeile( p ) ).join( '' );
		$( '[data-andere]' ).innerHTML = rest.map( ( [ p ] ) => zeile( p ) ).join( '' );
		$( 'summary' ).textContent = `Jemand anderes (${ rest.length })`;
		mehr.open = rest.some( ( [ p ] ) => p.nr === elf[ platz ] );
	};
	const neu = () => { fremd = false; fehlt = 0; zeichne(); auswahl(); merken(); };
	const zeigen = ( ziel ) => {
		ziel.focus( { preventScroll: true } );
		const r = ziel.parentElement.getBoundingClientRect();
		if ( r.top < 0 || r.top > innerHeight - 160 ) ziel.parentElement.scrollIntoView( { block: r.height > innerHeight * .8 ? 'start' : 'nearest', behavior: matchMedia( '(prefers-reduced-motion: reduce)' ).matches ? 'auto' : 'smooth' } );
	};
	/* Steht die Elf, will man sie auch sehen. Auf dem Handy liegt das Feld über der Liste. */
	const zumFeld = () => {
		$( '#elf-steht' ).focus( { preventScroll: true } );
		const f = $( '.elf__tafel' ), r = f.getBoundingClientRect();
		if ( r.top < -60 ) f.scrollIntoView( { block: 'start', behavior: matchMedia( '(prefers-reduced-motion: reduce)' ).matches ? 'auto' : 'smooth' } );
	};
	const naechster = () => { for ( let i = 1; i <= 11; i++ ) { const p = ( Math.max( platz, 0 ) + i ) % 11; if ( ! elf[ p ] ) return p; } return -1; };

	seite.addEventListener( 'click', ( e ) => {
		const k = e.target.closest( 'button' );
		if ( ! k ) return;
		if ( k.dataset.platz ) { platz = platz === +k.dataset.platz && voll() ? -1 : +k.dataset.platz; neu(); if ( platz < 0 ) zumFeld(); else zeigen( wer ); }
		if ( k.dataset.wer ) {
			const nr = +k.dataset.wer, alt = elf.indexOf( nr );
			if ( alt === platz ) elf[ platz ] = 0;
			else { if ( alt >= 0 ) elf[ alt ] = elf[ platz ]; elf[ platz ] = nr; platz = naechster(); }
			neu();
			if ( platz < 0 ) zumFeld(); else zeigen( wer );
		}
		if ( k.dataset.formation && k.dataset.formation !== form ) umstellen( k.dataset.formation );
		if ( 'doch' in k.dataset ) { platz = -1; neu(); zumFeld(); }
		if ( 'neu' in k.dataset ) { vorhin = fremd ? null : [ form, [ ...elf ] ]; elf.fill( 0 ); platz = 0; neu(); zeigen( wer ); }
		if ( 'zurueck' in k.dataset ) { [ form, elf ] = vorhin; vorhin = null; platz = -1; neu(); zumFeld(); }
		if ( 'link' in k.dataset ) { const url = adresse(), s = $( '.elf__fertig [role="status"]' ); ( navigator.clipboard?.writeText( url ) ?? Promise.reject() ).then( () => { s.textContent = 'Der Link ist kopiert.'; }, () => { s.textContent = url; } ); }
		if ( 'bild' in k.dataset ) bild();
	} );

	/* Beim Wechsel der Formation zählt zuerst, wo jemand spielen kann, dann der kürzeste Weg. Der Torwart bleibt im Tor. */
	const umstellen = ( neue ) => {
		const alt = plaetze(), ziel = d.formationen[ neue ], paare = [], von = new Set(), nach = new Set(), n = Array( 11 ).fill( 0 );
		elf.forEach( ( nr, i ) => { if ( nr ) ziel.forEach( ( [ kurz, x, y ], j ) => paare.push( [ Math.hypot( alt[ i ][ 1 ] - x, ( alt[ i ][ 2 ] - y ) * 1.4 ) + ( ( i === 0 ) === ( j === 0 ) ? 0 : 500 ) + ( passt( leute.get( nr ), kurz ) < 99 ? passt( leute.get( nr ), kurz ) * 3 : 140 ), i, j ] ) ); } );
		paare.sort( ( a, b ) => a[ 0 ] - b[ 0 ] ).forEach( ( [ , i, j ] ) => { if ( von.has( i ) || nach.has( j ) ) return; von.add( i ); nach.add( j ); n[ j ] = elf[ i ]; } );
		// Danach tauschen, solange zwei Plätze zusammen besser passen.
		const kosten = {};
		paare.forEach( ( [ k, i, j ] ) => { kosten[ `${ elf[ i ] }-${ j }` ] = k; } );
		const k = ( nr, j ) => nr ? kosten[ `${ nr }-${ j }` ] : 0;
		for ( let besser = true; besser; ) {
			besser = false;
			for ( let a = 0; a < 11; a++ ) for ( let b = a + 1; b < 11; b++ ) if ( k( n[ a ], b ) + k( n[ b ], a ) < k( n[ a ], a ) + k( n[ b ], b ) - .01 ) { [ n[ a ], n[ b ] ] = [ n[ b ], n[ a ] ]; besser = true; }
		}
		// Wer mit denselben Leuten zurückwechselt, bekommt seine Aufstellung von vorhin.
		const wer11 = ( e ) => [ ...e ].sort( ( a, b ) => a - b ).join();
		plaene[ form ] = elf;
		form = neue;
		elf = plaene[ neue ] && wer11( plaene[ neue ] ) === wer11( n ) ? [ ...plaene[ neue ] ] : n;
		if ( ! voll() && ( platz < 0 || elf[ platz ] ) ) platz = elf.indexOf( 0 );
		neu();
	};

	const adresse = () => ( document.querySelector( 'link[rel="canonical"]' )?.href || location.origin + location.pathname ) + anker();
	const bild = async () => {
		const titel = `Meine Elf ${ d.gegen || 'für Gladbach' }`, meldung = $( '.elf__fertig [role="status"]' );
		meldung.textContent = '';
		const ging = await window.dctBild?.( {
			ueber: `Formation ${ form }`, zahl: '', satz: titel, text: `${ titel }. Wen würdest du aufstellen?`, url: adresse(), datei: 'meine-elf',
			alt: `${ titel }, ${ form }: ${ elf.map( ( nr ) => leute.get( nr ).kurz ).join( ', ' ) }`,
			grafik: ( c, b, h, f ) => {
				const m = b / 70, r = 37;
				c.fillStyle = '#00803c'; c.fillRect( 0, 0, b, h );
				c.save(); c.beginPath(); c.rect( 0, 0, b, h ); c.clip();
				c.translate( m, h - 53.5 * m ); c.scale( m, m ); c.strokeStyle = 'rgba(255,255,255,.45)'; c.lineWidth = 3 / m;
				c.stroke( new Path2D( 'M0 -40V52.5H68V-40M0 0H68M13.84 52.5V36H54.16V52.5M26.69 36A9.15 9.15 0 0 1 41.31 36M24.85 0a9.15 9.15 0 1 0 18.3 0a9.15 9.15 0 1 0 -18.3 0' ) );
				c.restore();
				c.textAlign = 'center';
				plaetze().forEach( ( [ , x, y ], i ) => {
					const p = leute.get( elf[ i ] ), px = Math.min( b - 74, Math.max( 74, x / 100 * b ) ), py = y / 100 * h;
					c.fillStyle = f.WEISS; c.beginPath(); c.arc( px, py, r, 0, 7 ); c.fill();
					c.fillStyle = f.SCHWARZ; c.font = '900 50px Sofia'; c.fillText( p.nr, px, py + 17 );
					c.font = '900 40px Sofia';
					const w = c.measureText( p.kurz ).width + 16;
					c.fillRect( px - w / 2, py + r + 7, w, 42 );
					c.fillStyle = f.WEISS; c.fillText( p.kurz, px, py + r + 41 );
				} );
			},
		} );
		if ( ! ging ) meldung.textContent = 'Das Bild ließ sich in deinem Browser nicht erstellen. Der Link funktioniert.';
	};

	const start = () => { fehlt = 0; const da = lesen(); if ( history.state?.eigen ) fehlt = 0; fremd = da && voll() && ! history.state?.eigen; platz = da && voll() ? -1 : Math.max( 0, elf.indexOf( 0 ) ); zeichne(); auswahl(); };
	addEventListener( 'hashchange', start );
	start();
	$$( '.elf__tafel, .elf__seite, [data-hinweis]' ).forEach( ( t ) => { t.hidden = false; } );
	$( '.elf__kader' ).hidden = true;
	seite.classList.add( 'ist-bereit' );
} )();
