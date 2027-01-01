/* Seite „Jahrhundertelf“: die Elf der Fans von 2000 umstellen, als Bild oder Link teilen. Die Aufstellung steht nur in der Adresse, gespeichert wird nichts. */
( () => {
	const seite = document.querySelector( '[data-jelf]' );
	if ( ! seite ) return;
	const d = JSON.parse( seite.querySelector( 'script' ).textContent ), $ = ( s ) => seite.querySelector( s ), $$ = ( s ) => [ ...seite.querySelectorAll( s ) ];
	const leute = new Map( d.leute.map( ( [ id, name, kurz, jahre, teil, spiele, tore, meister, von, bis, bild, url ] ) => [ id, { id, name, kurz, jahre, teil, spiele, tore, meister, von, bis, bild: bild && ( /^https?:/.test( bild ) ? bild : d.bilder + bild ), url: /^https?:/.test( url ) ? url : d.seiten + url, suche: '' } ] ) );
	if ( d.wahl.some( ( id ) => ! leute.has( id ) ) ) return;
	const START = '4-4-2', MEHR = 12, feld = $( '.jelf__feld ol' ), wahl = $( '.jelf__wahl' ), liste = $( '.jelf__liste' ), suche = $( '#je-suche' ), status = $( '[role="status"]' ), knoepfe = $$( '[data-formation]' );
	const FRAGE = { Tor: 'Wer steht im Tor?', Abwehr: 'Wer spielt in der Abwehr?', Mittelfeld: 'Wer spielt im Mittelfeld?', Sturm: 'Wer spielt im Sturm?' };
	const REIHE = [ 'Tor', 'Abwehr', 'Mittelfeld', 'Sturm' ];
	let form = START, elf = [ ...d.wahl ], platz = -1, fremd = false, zeit = '', alle = false;
	const ohne = ( t ) => t.normalize( 'NFD' ).replace( /[\u0300-\u036f]/g, '' ).replace( /ß/g, 'ss' ).replace( /ø/gi, 'o' ).replace( /ł/gi, 'l' ).replace( /đ/gi, 'd' ).toLowerCase();
	leute.forEach( ( p ) => { p.suche = ohne( p.name ); } );
	const plaetze = () => d.formationen[ form ], zahl = ( n ) => String( n ).replace( /\B(?=(\d{3})+$)/g, '.' ), menge = ( n, ein, viele ) => `${ zahl( n ) } ${ n === 1 ? ein : viele }`;
	const wort = ( n ) => [ 'keinen', 'einen', 'zwei', 'drei', 'vier', 'fünf', 'sechs', 'sieben', 'acht', 'neun', 'zehn', 'alle elf' ][ n ];
	const anders = ( n ) => n === 1 ? 'Einer ist anders' : `${ wort( n )[ 0 ].toUpperCase() + wort( n ).slice( 1 ) } sind anders`;
	const getauscht = () => elf.filter( ( id ) => ! d.wahl.includes( id ) ).length, wieGewaehlt = () => form === START && elf.every( ( id, i ) => id === d.wahl[ i ] );
	const zahlen = ( p ) => `${ p.jahre }, ${ menge( p.spiele, 'Spiel', 'Spiele' ) }${ p.tore ? `, ${ menge( p.tore, 'Tor', 'Tore' ) }` : '' }`.replace( / (?=Spiel|Tor)/g, '\u00a0' );
	const gesicht = ( p ) => p.bild ? `<img class="gesicht" src="${ p.bild }" width="160" height="160" alt="" decoding="async">` : `<i aria-hidden="true">${ p.name[ 0 ] + p.kurz.replace( /^.\. /, '' )[ 0 ] }</i>`;

	/* Adresse: #4-4-2_ewib.1cv8… mit den Nummern der Spieler */
	const lesen = () => {
		const m = location.hash.match( /^#([\d-]+)_([a-z0-9.-]+)$/ ), ids = m ? m[ 2 ].split( '.' ) : [];
		if ( ! m || ! d.formationen[ m[ 1 ] ] || ids.length !== 11 || new Set( ids ).size !== 11 || ids.some( ( id ) => ! leute.has( id ) ) ) return false;
		form = m[ 1 ];
		elf = ids;
		return true;
	};
	const anker = () => wieGewaehlt() ? '' : `#${ form }_${ elf.join( '.' ) }`;
	/* Wer selbst umstellt, hinterlässt das im Verlauf. Fehlt der Vermerk, kam die Elf mit einem Link. */
	const merken = () => history.replaceState( { eigen: 1 }, '', location.pathname + location.search + anker() );

	feld.innerHTML = elf.map( ( _, i ) => `<li><button type="button" data-platz="${ i }"></button></li>` ).join( '' );
	const punkte = [ ...feld.children ];
	const zeichne = () => {
		knoepfe.forEach( ( k ) => k.setAttribute( 'aria-pressed', k.dataset.formation === form ) );
		punkte.forEach( ( li, i ) => {
			const [ teil, x, y ] = plaetze()[ i ], p = leute.get( elf[ i ] ), k = li.firstChild;
			li.style.cssText = `--x:${ x }%;--y:${ y }%`;
			li.className = ( i === platz ? 'ist-dran' : '' ) + ( d.wahl.includes( p.id ) ? '' : ' ist-neu' ) + ( plaetze().filter( ( q ) => Math.abs( q[ 2 ] - y ) < 13 ).length > 4 ? ' ist-eng' : '' );
			if ( k.dataset.wer !== p.id ) {
				k.innerHTML = `${ gesicht( p ) }<b aria-hidden="true">${ p.kurz }</b><span class="screen-reader-text"></span>`;
				k.dataset.wer = p.id;
			}
			k.lastChild.textContent = `${ p.name }, ${ teil }, austauschen`;
			k.setAttribute( 'aria-pressed', i === platz );
		} );
		const n = getauscht(), da = elf.map( ( id ) => leute.get( id ) ), summe = ( f ) => da.reduce( ( s, p ) => s + p[ f ], 0 );
		$( '[data-titel]' ).textContent = fremd ? 'Diese Elf hat dir jemand geschickt' : n || ! wieGewaehlt() ? 'Deine Jahrhundertelf' : 'Gewählt im Jahr 2000';
		$( '[data-summe]' ).textContent = `${ ! n ? '' : fremd ? `${ anders( n ) } als bei der Wahl im Jahr 2000. ` : `Du hast ${ wort( n ) } getauscht. ` }Zusammen ${ menge( summe( 'spiele' ), 'Ligaspiel', 'Ligaspiele' ) } und ${ menge( summe( 'tore' ), 'Tor', 'Tore' ) } für Gladbach.`;
		$( '[data-leute]' ).innerHTML = da.map( ( p ) => `<li><a href="${ p.url }">${ p.name }</a> <span>${ zahlen( p ) }</span></li>` ).join( '' );
		$( '[data-zurueck]' ).hidden = wieGewaehlt();
	};

	/* Die Auswahl zum Platz: erst der Mannschaftsteil nach Spielen, mit Suche alle */
	const auswahl = () => {
		wahl.hidden = platz < 0;
		liste.hidden = platz >= 0;
		if ( platz < 0 ) return;
		const teil = plaetze()[ platz ][ 0 ], p = leute.get( elf[ platz ] ), frage = ohne( suche.value.trim() ), [ von, bis ] = zeit ? zeit.split( '-' ).map( Number ) : [ 0, 9999 ];
		$( '#je-wahl' ).textContent = FRAGE[ teil ];
		$( '.jelf__wer' ).innerHTML = `Bisher <a href="${ p.url }">${ p.name }</a>, ${ zahlen( p ) }.`;
		$$( '[data-zeit]' ).forEach( ( k ) => k.setAttribute( 'aria-pressed', k.dataset.zeit === ( frage ? '' : zeit ) ) );
		const da = [ ...leute.values() ].filter( ( q ) => ! elf.includes( q.id ) && ( frage ? q.suche.includes( frage ) : q.teil === teil && q.von <= bis && q.bis >= von ) ), schon = frage && elf.map( ( id ) => leute.get( id ) ).find( ( q ) => q.suche.includes( frage ) );
		// Bei der Suche zuerst, wer auf den Platz passt, und wessen Nachname so anfängt.
		if ( frage ) da.sort( ( a, b ) => ( b.teil === teil ) - ( a.teil === teil ) || b.suche.split( ' ' ).some( ( w ) => w.startsWith( frage ) ) - a.suche.split( ' ' ).some( ( w ) => w.startsWith( frage ) ) || b.spiele - a.spiele );
		const viele = alle ? da : da.slice( 0, MEHR );
		$( '.jelf__leute' ).innerHTML = viele.map( ( q ) => `<li><button type="button" data-nimm="${ q.id }">${ gesicht( q ) }<span>${ q.name }<small>${ q.teil === teil ? '' : `${ q.teil }, ` }${ zahlen( q ) }</small></span></button></li>` ).join( '' ) || `<li class="jelf__keiner">${ schon ? `${ schon.name } steht schon in deiner Elf.` : 'Keinen gefunden.' }</li>`;
		$( '[data-mehr]' ).textContent = `Alle ${ da.length } zeigen`;
		$( '.jelf__mehr' ).hidden = viele.length === da.length;
	};
	const sanft = () => matchMedia( '(prefers-reduced-motion: reduce)' ).matches ? 'auto' : 'smooth';
	const zurAuswahl = () => {
		$( '#je-wahl' ).focus( { preventScroll: true } );
		const r = wahl.getBoundingClientRect();
		if ( r.top < 0 || r.top > innerHeight - 260 ) wahl.scrollIntoView( { block: 'start', behavior: sanft() } );
	};
	const zumFeld = ( i ) => {
		punkte[ i ].firstChild.focus( { preventScroll: true } );
		const r = $( '.jelf__tafel' ).getBoundingClientRect();
		if ( r.top < -60 || r.top > innerHeight / 2 ) $( '.jelf__tafel' ).scrollIntoView( { block: 'start', behavior: sanft() } );
	};
	const zu = () => { const i = platz; platz = -1; zeichne(); auswahl(); if ( i >= 0 ) zumFeld( i ); };

	/* Bei einer anderen Formation zählt erst der Mannschaftsteil, dann der kürzeste Weg. */
	const umstellen = ( neue ) => {
		const alt = plaetze(), ziel = d.formationen[ neue ], kosten = ( i, j ) => {
			const [ t, x, y ] = ziel[ j ], p = leute.get( elf[ i ] );
			return Math.hypot( alt[ i ][ 1 ] - x, alt[ i ][ 2 ] - y ) + ( t === p.teil ? 0 : 70 * Math.abs( REIHE.indexOf( t ) - REIHE.indexOf( p.teil ) ) ** 2 ) + ( ( t === 'Tor' ) === ( alt[ i ][ 0 ] === 'Tor' ) ? 0 : 999 );
		};
		const n = ziel.map( ( _, j ) => j ); // n[ Platz ] = bisheriger Platz
		for ( let besser = true; besser; ) {
			besser = false;
			for ( let a = 0; a < 11; a++ ) for ( let b = a + 1; b < 11; b++ ) if ( kosten( n[ a ], b ) + kosten( n[ b ], a ) < kosten( n[ a ], a ) + kosten( n[ b ], b ) - .01 ) { [ n[ a ], n[ b ] ] = [ n[ b ], n[ a ] ]; besser = true; }
		}
		elf = n.map( ( i ) => elf[ i ] );
		form = neue;
		// Mit denselben elf zurück auf 4-4-2 steht wieder die Wahl von 2000.
		if ( form === START && ! getauscht() ) elf = [ ...d.wahl ];
	};

	seite.addEventListener( 'click', ( e ) => {
		const k = e.target.closest( 'button' );
		if ( ! k ) return;
		status.textContent = '';
		if ( k.dataset.platz ) {
			if ( platz === +k.dataset.platz ) { zu(); return; }
			platz = +k.dataset.platz; suche.value = ''; alle = false;
			zeichne(); auswahl(); zurAuswahl();
		} else if ( k.dataset.nimm ) {
			elf[ platz ] = k.dataset.nimm; fremd = false;
			zu(); merken();
		} else if ( k.dataset.formation && k.dataset.formation !== form ) {
			umstellen( k.dataset.formation ); fremd = false; platz = -1;
			zeichne(); auswahl(); merken();
		} else if ( 'zeit' in k.dataset ) { zeit = k.dataset.zeit; suche.value = ''; alle = false; auswahl(); }
		else if ( 'mehr' in k.dataset ) { const n = $$( '[data-nimm]' ).length; alle = true; auswahl(); $$( '[data-nimm]' )[ n ]?.focus(); }
		else if ( 'doch' in k.dataset ) zu();
		else if ( 'zurueck' in k.dataset ) { form = START; elf = [ ...d.wahl ]; fremd = false; zeichne(); merken(); $( '#je-liste' ).focus( { preventScroll: true } ); }
		else if ( 'link' in k.dataset ) { const url = adresse(); ( navigator.clipboard?.writeText( url ) ?? Promise.reject() ).then( () => { status.textContent = 'Der Link ist kopiert.'; }, () => { status.textContent = url; } ); }
		else if ( 'bild' in k.dataset ) bild();
	} );
	suche.addEventListener( 'input', () => { alle = false; auswahl(); } );
	wahl.addEventListener( 'keydown', ( e ) => { if ( e.key === 'Escape' && ! ( e.target === suche && suche.value ) ) zu(); } );

	const adresse = () => ( document.querySelector( 'link[rel="canonical"]' )?.href || location.origin + location.pathname ) + anker();
	const bild = async () => {
		const n = getauscht(), titel = n ? 'Meine Jahrhundertelf' : 'Gladbachs Jahrhundertelf';
		const ging = await window.dctBild?.( {
			ueber: n ? `${ anders( n ) } als bei der Wahl im Jahr 2000` : 'Gewählt von den Fans im Jahr 2000', zahl: '', satz: titel, text: `${ titel }. Wen würdest du tauschen?`, url: adresse(), datei: 'jahrhundertelf',
			alt: `${ titel }, ${ form }: ${ elf.map( ( id ) => leute.get( id ).kurz ).join( ', ' ) }`,
			grafik: ( c, b, h, f ) => {
				const m = b / 70;
				c.fillStyle = '#00803c'; c.fillRect( 0, 0, b, h );
				c.save(); c.beginPath(); c.rect( 0, 0, b, h ); c.clip();
				c.translate( m, h - 53.5 * m ); c.scale( m, m ); c.strokeStyle = 'rgba(255,255,255,.45)'; c.lineWidth = 3 / m;
				c.stroke( new Path2D( 'M0 -40V52.5H68V-40M0 0H68M13.84 52.5V36H54.16V52.5M26.69 36A9.15 9.15 0 0 1 41.31 36M24.85 0a9.15 9.15 0 1 0 18.3 0a9.15 9.15 0 1 0 -18.3 0' ) );
				c.restore();
				c.textAlign = 'center';
				plaetze().forEach( ( [ , x, y ], i ) => {
					// Weiß die Gewählten von 2000, schwarz mit weißem Rand die neuen.
					const p = leute.get( elf[ i ] ), neu = ! d.wahl.includes( p.id ), py = y / 100 * h;
					let px = x / 100 * b;
					c.font = '900 42px Sofia';
					const w = c.measureText( p.kurz ).width + 20;
					px = Math.min( b - w / 2 - 8, Math.max( w / 2 + 8, px ) );
					c.fillStyle = neu ? f.SCHWARZ : f.WEISS; c.strokeStyle = f.WEISS; c.lineWidth = 5;
					c.beginPath(); c.arc( px, py, 20, 0, 7 ); c.fill(); c.stroke();
					c.fillStyle = f.SCHWARZ; c.fillRect( px - w / 2, py + 32, w, 46 );
					c.fillStyle = f.WEISS; c.fillText( p.kurz, px, py + 69 );
				} );
			},
		} );
		if ( ! ging ) status.textContent = 'Das Bild ließ sich in deinem Browser nicht erstellen. Der Link funktioniert.';
	};

	const start = () => { platz = -1; if ( ! lesen() ) { form = START; elf = [ ...d.wahl ]; } fremd = !! anker() && ! history.state?.eigen; zeichne(); auswahl(); };
	addEventListener( 'hashchange', start );
	start();
	seite.classList.add( 'ist-bereit' );
} )();
