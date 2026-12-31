/* „Tippspiel“: das nächste Spiel auf der Anzeigetafel tippen, weiter voraus tippen und die eigene Bilanz sehen. Gerechnet und gespeichert wird nur in diesem Browser (js/tipp.js). */
( () => {
	const main = document.querySelector( '.tipp' ), d = JSON.parse( document.getElementById( 't-daten' )?.textContent || 'null' );
	if ( ! main || ! d || ! window.dctTipp ) return;
	const { ORT, MAX, code, lies, hole, sichere, punkte } = window.dctTipp;
	const $ = ( s ) => main.querySelector( s ), $$ = ( s ) => [ ...main.querySelectorAll( s ) ], WORT = 'null ein zwei drei vier fünf sechs sieben acht neun zehn elf zwölf'.split( ' ' );
	const zahl = ( n, k = 0 ) => n.toLocaleString( 'de-DE', { minimumFractionDigits: k, maximumFractionDigits: k } ), menge = ( n, eins, viele ) => `${ zahl( n ) }\u00a0${ n === 1 ? eins : viele }`, mal = ( n ) => ( WORT[ n ] ? `${ WORT[ n ] }mal` : `${ zahl( n ) }-\u2060mal` );
	const gross = ( t ) => t[ 0 ].toUpperCase() + t.slice( 1 ), summe = ( l, f ) => l.reduce( ( a, x ) => a + f( x ), 0 ), stand = ( t ) => t.join( ':' );
	const el = ( n, k, t ) => { const e = document.createElement( n ); if ( k ) e.className = k; if ( t !== undefined ) e.textContent = t; return e; };
	const ruhig = matchMedia( '(prefers-reduced-motion:reduce)' ), hin = ( e ) => e.scrollIntoView( { block: 'start', behavior: ruhig.matches ? 'auto' : 'smooth' } );
	const am = new Map( d.map( ( s ) => [ s.nr, s ] ) ), saison = ( s ) => Math.floor( s.nr / 100 ), name = ( j ) => `${ 2026 + j }/${ String( 27 + j ).padStart( 2, '0' ).slice( -2 ) }`;
	const jetzt = () => Date.now() / 1000, offen = ( s ) => !! s && ! s.tore && s.zeit > jetzt(), offene = () => d.filter( offen );
	const teams = ( s ) => ( s.heim ? [ 'Gladbach', s.gegner ] : [ s.gegner, 'Gladbach' ] );
	const paarung = ( s ) => teams( s ).join( '\u00a0– ' );
	const zettel = $( '[data-zettel]' ), felder = $$( '.tipp__team input' ), steht = $( '[data-steht]' ), hinweis = $( '[data-hinweis]' ), ansage = $( '[data-ansage]' ), eigen = $( '[data-verwalten]' ), meldung = $( '[data-meldung]' ), zurueck = $( '[data-zurueck]' );
	let mein = hole(), dran = null, fremd = null, geloescht = null, wecker = 0, ganz = false, alles = false;

	/* ---------- Die Anzeigetafel ---------- */
	const wert = ( f ) => Math.min( MAX, Math.max( 0, Math.trunc( +f.value ) || 0 ) ), eingabe = () => felder.map( wert );
	const melde = ( text ) => { hinweis.textContent = text; hinweis.hidden = ! text; };
	/* Die Spiele, die schon einen Termin haben: mindestens drei, höchstens neun. Der letzte Spieltag steht zwar fest, liegt aber noch weit weg. */
	const bald = () => { const l = offene(), n = l.findIndex( ( s ) => ! s.fest ); return l.slice( 0, Math.min( 9, Math.max( 3, n < 0 ? 9 : n ) ) ); };
	const naechstes = ( s ) => bald().find( ( x ) => x.zeit > s.zeit && ! mein.has( x.nr ) );
	const tafel = () => {
		if ( ! zettel || ! dran ) return;
		const t = mein.get( dran.nr ), neu = ! t || stand( t ) !== stand( eingabe() ), weiter = naechstes( dran );
		$( '[data-abgabe]' ).hidden = ! neu;
		$( '[data-abgabe] button' ).textContent = t ? 'Tipp ändern' : 'Tipp abgeben';
		steht.hidden = neu;
		felder.forEach( ( f ) => { f.parentNode.querySelector( '[data-um="-1"]' ).setAttribute( 'aria-disabled', String( wert( f ) === 0 ) ); f.parentNode.querySelector( '[data-um="1"]' ).setAttribute( 'aria-disabled', String( wert( f ) === MAX ) ); } );
		if ( neu ) return;
		$( '[data-antwort]' ).replaceChildren( el( 'b', '', `Dein Tipp steht: ${ stand( t ) }.` ), ` ${ dran.rechnung ? ( stand( dran.rechnung ) === stand( t ) ? 'Die Rechnung tippt dasselbe.' : `Die Rechnung tippt ${ stand( dran.rechnung ) }.` ) : dran.pokal ? 'Im Pokal setzt die Rechnung aus.' : 'Die Rechnung hat noch nicht getippt.' }` );
		$( '[data-weiter]' ).hidden = ! weiter;
		$( '[data-weiter]' ).textContent = weiter ? `Weiter mit ${ weiter.gegner }` : '';
	};
	const lade = ( s ) => {
		dran = s;
		/* Plus und Minus ändern ein Feld, das gerade nicht dran ist. Vorleseprogramme sagen den neuen Stand deshalb eigens an. */
		ansage.textContent = '';
		const t = mein.get( s.nr ) || [ 0, 0 ], wer = teams( s );
		$( '[data-wann]' ).textContent = s.wann;
		$( '[data-paarung]' ).textContent = `${ wer.join( ' gegen ' ) }, dein Tipp`;
		$( '[data-zuletzt]' ).textContent = s.zuletzt;
		$( '[data-zuletzt]' ).hidden = ! s.zuletzt;
		$$( '.tipp__team' ).forEach( ( e, i ) => {
			e.classList.toggle( 'ist-wir', wer[ i ] === 'Gladbach' );
			e.querySelector( 'label b' ).textContent = wer[ i ];
			e.querySelector( '[data-um="-1"]' ).setAttribute( 'aria-label', `Ein Tor weniger für ${ wer[ i ] }` );
			e.querySelector( '[data-um="1"]' ).setAttribute( 'aria-label', `Ein Tor mehr für ${ wer[ i ] }` );
			felder[ i ].value = t[ i ];
		} );
		tafel();
	};

	/* ---------- Der Stand gegen die Rechnung ---------- */
	const gewertet = ( j ) => d.filter( ( s ) => s.tore && mein.has( s.nr ) && ( j === undefined || saison( s ) === j ) );
	const ich = ( s ) => punkte( mein.get( s.nr ), s.tore ), sie = ( s ) => punkte( s.rechnung, s.tore ), beide = ( l ) => l.filter( ( s ) => s.rechnung );
	const wieviel = ( n ) => ( n ? `${ WORT[ n ] } Punkte` : 'kein Punkt' );
	const duell = () => {
		const j = saison( offene()[ 0 ] || d.at( -1 ) || { nr: 0 } ), da = gewertet( j ), l = beide( da ), eben = $( '[data-eben]' ), laeuft = d.filter( ( s ) => ! s.tore && ! offen( s ) && mein.has( s.nr ) ).at( -1 ), z = da.at( -1 );
		$( '[data-du]' ).textContent = zahl( summe( l, ich ) );
		$( '[data-die]' ).textContent = zahl( summe( l, sie ) );
		$( '[data-liga]' ).hidden = l.length === da.length;
		eben.hidden = ! laeuft && ! z;
		if ( laeuft ) eben.textContent = `${ jetzt() - laeuft.zeit < 9000 ? `Gegen ${ laeuft.den } läuft es gerade.` : `Das Ergebnis gegen ${ laeuft.den } fehlt hier noch.` } Dein Tipp: ${ stand( mein.get( laeuft.nr ) ) }.${ laeuft.rechnung ? ` Die Rechnung: ${ stand( laeuft.rechnung ) }.` : '' }`;
		else if ( z ) eben.textContent = `Zuletzt gegen ${ z.den }: ${ wieviel( ich( z ) ) } für dich${ z.rechnung ? `, ${ sie( z ) === ich( z ) ? 'genauso viele für' : sie( z ) ? `${ WORT[ sie( z ) ] } für` : 'keiner für' } die Rechnung` : '' }.`.replace( 'kein Punkt für dich, genauso viele für', 'kein Punkt für dich und keiner für' );
	};

	/* ---------- Voraus tippen ---------- */
	const plan = () => {
		const l = offene(), kurz = bald(), mehr = $( '[data-mehr]' );
		$( '[data-plan]' ).hidden = l.length < 2;
		mehr.hidden = ganz || kurz.length === l.length;
		mehr.firstElementChild.textContent = `Alle ${ l.length } Spiele bis zum Saisonende`;
		$( '[data-liste]' ).replaceChildren( ...( ganz ? l : kurz ).map( ( s ) => {
			const li = el( 'li' ), k = el( 'button' ), t = mein.get( s.nr ), wer = el( 'span', 'tipp__wer' );
			k.type = 'button'; k.dataset.nr = s.nr;
			if ( s === dran ) k.setAttribute( 'aria-current', 'true' );
			wer.append( el( 'b', '', paarung( s ) ), el( 'small', '', `${ s.fest ? '' : 'um den ' }${ s.tag }, ${ s.runde }` ) );
			k.append( wer, el( 'span', t ? 'tipp__mein' : 'tipp__offen', t ? stand( t ) : 'tippen' ) );
			li.append( k );
			return li;
		} ) );
	};

	/* ---------- Die Bilanz ---------- */
	const karte = ( titel, zahlwort, text ) => { const li = el( 'li' ); li.append( el( 'h3', '', titel ), el( 'b', '', zahlwort ), el( 'p', '', text ) ); return li; };
	const ligapunkte = ( t, s ) => { const [ a, b ] = s.heim ? t : [ t[ 1 ], t[ 0 ] ]; return a > b ? 3 : a === b ? 1 : 0; };
	const fakten = ( l ) => {
		const aus = [], n = l.length, genau = l.filter( ( s ) => ich( s ) === 4 ), liga = l.filter( ( s ) => ! s.pokal ), da = beide( l );
		aus.push( karte( 'Genau getroffen', genau.length ? gross( mal( genau.length ) ) : 'Noch nie', genau.length ? `${ genau.length > 1 ? 'Zuletzt: ' : '' }${ paarung( genau.at( -1 ) ) } ${ stand( genau.at( -1 ).tore ) }.` : 'Vier Punkte gab es für dich bisher nicht.' ) );
		if ( n > 2 && da.length ) aus.push( karte( 'Punkte pro Tipp', zahl( summe( da, ich ) / da.length, 1 ), `Die Rechnung holt in denselben Spielen ${ zahl( summe( da, sie ) / da.length, 1 ) }.` ) );
		if ( liga.length > 2 ) {
			const soll = summe( liga, ( s ) => ligapunkte( mein.get( s.nr ), s ) ), ist = summe( liga, ( s ) => ligapunkte( s.tore, s ) ), mehr = soll - ist;
			aus.push( karte( mehr > 2 ? 'Durch die Vereinsbrille' : mehr < -2 ? 'Zu wenig zugetraut' : 'Gut eingeschätzt', menge( soll, 'Punkt', 'Punkte' ), `hätte Gladbach geholt, wenn alles nach dir gegangen wäre. ${ ist === soll ? 'Genau so viele sind' : ist ? `${ gross( ist === 1 ? 'einer' : WORT[ ist ] || zahl( ist ) ) } ${ ist === 1 ? 'ist' : 'sind' }` : 'Keiner ist' } es geworden.` ) );
		}
		if ( n > 2 ) aus.push( karte( 'Tore pro Spiel', zahl( summe( l, ( s ) => mein.get( s.nr )[ 0 ] + mein.get( s.nr )[ 1 ] ) / n, 1 ), `hast du getippt. Gefallen sind ${ zahl( summe( l, ( s ) => s.tore[ 0 ] + s.tore[ 1 ] ) / n, 1 ) }.` ) );
		let serie = [], lauf = [];
		l.forEach( ( s ) => { lauf = ich( s ) ? [ ...lauf, s ] : []; if ( lauf.length > serie.length ) serie = lauf; } );
		if ( serie.length > 2 && serie.length < n ) aus.push( karte( 'Beste Serie', `${ serie.length } Spiele`, `nacheinander mit Punkten, vom ${ serie[ 0 ].tag } bis zum ${ serie.at( -1 ).tag }` ) );
		return aus;
	};
	const bilanz = () => {
		const alle = gewertet(), j = alle.length ? saison( alle.at( -1 ) ) : 0, l = gewertet( j ), n = l.length, kasten = $( '[data-bilanz]' ), frueher = $( '[data-frueher]' );
		kasten.hidden = ! n;
		$( '[data-bild]' ).hidden = ! n || ! window.dctBild;
		eigen.hidden = ! mein.size || !! fremd;
		if ( ! n ) return;
		const alt = offene()[ 0 ] && saison( offene()[ 0 ] ) !== j;
		$( '#t-bilanz-titel' ).textContent = `${ alt ? `Saison ${ name( j ) }: ` : '' }${ menge( summe( l, ich ), 'Punkt', 'Punkte' ) } aus ${ menge( n, 'Tipp', 'Tipps' ) }`;
		/* Je Spiel eine Säule: nach oben die eigenen Punkte, nach unten die der Rechnung. */
		const leiste = $( '[data-leiste]' );
		leiste.setAttribute( 'aria-label', `Punkte je Spiel. Du: ${ l.map( ich ).join( ', ' ) }. Die Rechnung: ${ l.map( ( s ) => ( s.rechnung ? sie( s ) : 'ohne Tipp' ) ).join( ', ' ) }.` );
		leiste.replaceChildren( ...l.map( ( s ) => { const e = el( 'span' ), a = el( 'i' ), b = el( 'i' ); a.style.setProperty( '--p', ich( s ) ); b.style.setProperty( '--p', s.rechnung ? sie( s ) : 0 ); e.title = `${ paarung( s ) } ${ stand( s.tore ) }`; e.append( a, b ); return e; } ) );
		$( '[data-fakten]' ).replaceChildren( ...fakten( l ) );
		const mehr = $( '[data-alle]' ), zeilen = [ ...l ].reverse().slice( 0, alles || n < 11 ? n : 8 );
		mehr.hidden = zeilen.length === n;
		mehr.firstElementChild.textContent = `Alle ${ n } Tipps zeigen`;
		$( '[data-tabelle]' ).replaceChildren( ...zeilen.map( ( s ) => {
			const z = el( 'tr' ), th = el( 'th' ), w = el( s.zettel ? 'a' : 'span', '', `${ paarung( s ) } ${ stand( s.tore ) }` ), zelle = ( t, p ) => { const td = el( 'td', p === undefined ? '' : `ist-${ p }`, t ); if ( p !== undefined ) td.append( ' ', el( 'b', '', String( p ) ), el( 'span', 'screen-reader-text', ' Punkte' ) ); return td; };
			th.scope = 'row';
			if ( s.zettel ) w.href = s.zettel;
			th.append( w, el( 'small', '', `${ s.tag }, ${ s.runde }${ s.zusatz ? `, ${ s.zusatz === 'n. E.' ? 'nach 120 Minuten' : s.zusatz }` : '' }` ) );
			z.append( th, zelle( stand( mein.get( s.nr ) ), ich( s ) ), s.rechnung ? zelle( stand( s.rechnung ), sie( s ) ) : zelle( '–' ) );
			return z;
		} ) );
		const vorher = [ ...new Set( alle.map( saison ) ) ].filter( ( x ) => x !== j ).reverse();
		frueher.hidden = ! vorher.length;
		frueher.textContent = vorher.map( ( x ) => { const g = gewertet( x ), v = beide( g ); return `${ name( x ) }: ${ menge( summe( g, ich ), 'Punkt', 'Punkte' ) } aus ${ menge( g.length, 'Tipp', 'Tipps' ) }${ v.length ? `, die Rechnung holte ${ zahl( summe( v, sie ) ) }` : '' }.` } ).join( ' ' );
		dispatchEvent( new Event( 'resize' ) );
	};

	/* ---------- Alles zusammen ---------- */
	const zeige = () => {
		/* Mit dem Anpfiff ist das Spiel weg von der Tafel, dann rückt das nächste nach. */
		if ( zettel && ! offen( dran ) ) { const s = offene()[ 0 ], eben = dran; if ( s ) lade( s ); else zettel.hidden = true; if ( s && eben ) melde( `Gegen ${ eben.den } ist angepfiffen. Auf der Tafel steht jetzt das nächste Spiel.` ); }
		tafel(); duell(); plan(); bilanz();
		clearTimeout( wecker );
		const s = offene()[ 0 ];
		if ( s ) wecker = setTimeout( zeige, Math.min( ( s.zeit - jetzt() ) * 1000 + 500, 864e5 ) );
	};
	const merken = () => { geloescht = null; zurueck.hidden = true; meldung.textContent = ''; melde( sichere( mein ) ? '' : 'Dein Browser merkt sich hier nichts. Nimm unten den Link mit, dann sind deine Tipps nicht verloren.' ); zeige(); };
	const zurTafel = ( fokus ) => { hin( zettel ); fokus.focus( { preventScroll: true } ); };

	if ( zettel ) {
		felder.forEach( ( f ) => {
			f.addEventListener( 'focus', () => f.select() );
			f.addEventListener( 'input', () => { if ( f.value !== '' ) f.value = wert( f ); tafel(); } );
			f.addEventListener( 'blur', () => { f.value = wert( f ); } );
			f.parentNode.querySelectorAll( '[data-um]' ).forEach( ( k ) => k.addEventListener( 'click', () => { f.value = Math.min( MAX, Math.max( 0, wert( f ) + +k.dataset.um ) ); melde( '' ); tafel(); ansage.textContent = `${ teams( dran )[ felder.indexOf( f ) ] }: ${ f.value }`; } ) );
		} );
		zettel.addEventListener( 'submit', ( e ) => {
			e.preventDefault();
			const s = dran, t = eingabe();
			if ( ! offen( s ) ) { zeige(); melde( `Gegen ${ s.den } ist schon angepfiffen, der Tipp kommt zu spät.` ); return; }
			felder.forEach( ( f, i ) => { f.value = t[ i ]; } );
			mein.set( s.nr, t );
			merken();
			steht.focus( { preventScroll: true } );
			if ( steht.getBoundingClientRect().bottom > innerHeight ) steht.scrollIntoView( { block: 'nearest', behavior: ruhig.matches ? 'auto' : 'smooth' } );
		} );
		$( '[data-weiter]' ).addEventListener( 'click', () => { const s = naechstes( dran ); if ( s ) { lade( s ); plan(); zurTafel( felder[ 0 ] ); } } );
		$( '[data-weg]' ).addEventListener( 'click', () => { mein.delete( dran.nr ); merken(); lade( dran ); felder[ 0 ].focus( { preventScroll: true } ); ansage.textContent = 'Dein Tipp ist zurückgenommen.'; } );
		$( '[data-teilen]' ).hidden = ! window.dctBild;
		$( '[data-teilen]' ).addEventListener( 'click', () => {
			const s = dran, t = mein.get( s.nr ), wer = teams( s );
			window.dctBild( {
				ueber: s.wann.split( ', ' ).slice( 0, 3 ).join( ', ' ).replace( /, um den /, ' um den ' ), zahl: '', satz: 'Mein Tipp', text: `Mein Tipp für ${ wer.join( ' gegen ' ) }: ${ stand( t ) }. Und deiner?`, datei: `tipp-${ s.gegner.toLowerCase().replace( /[^a-z]+/g, '-' ) }`, alt: `Mein Tipp: ${ wer[ 0 ] } ${ stand( t ) } ${ wer[ 1 ] }`,
				grafik: ( c, b, h, f ) => {
					const hoch = Math.min( 380, ( h - 120 ) / 2 ), rechts = 270;
					wer.forEach( ( w, i ) => {
						const y = i * ( hoch + 14 ), wir = w === 'Gladbach';
						c.fillStyle = wir ? '#00803c' : f.WEISS; c.fillRect( 0, y, b - rechts - 14, hoch ); c.fillRect( b - rechts, y, rechts, hoch );
						c.fillStyle = wir ? f.WEISS : f.SCHWARZ; c.textBaseline = 'middle';
						let g = 170; do { g -= 4; c.font = `900 ${ g }px Sofia`; } while ( c.measureText( w ).width > b - rechts - 90 );
						c.fillText( w, 38, y + hoch / 2 + g * .04 );
						c.font = `900 ${ t[ i ] > 9 ? 260 : 330 }px Sofia`; c.textAlign = 'center'; c.fillText( String( t[ i ] ), b - rechts / 2, y + hoch / 2 + 13 ); c.textAlign = 'left';
					} );
					c.textBaseline = 'alphabetic'; c.fillStyle = f.MATT; c.font = '600 44px Instrument';
					if ( s.rechnung ) c.fillText( `Die Rechnung tippt ${ stand( s.rechnung ) }.`, 0, 2 * hoch + 92 );
				},
			} );
		} );
	}
	$( '[data-liste]' ).addEventListener( 'click', ( e ) => { const s = am.get( +e.target.closest( '[data-nr]' )?.dataset.nr ); if ( ! s ) return; if ( ! offen( s ) ) { zeige(); return; } melde( '' ); lade( s ); plan(); zurTafel( felder[ 0 ] ); } );
	$( '[data-mehr] button' ).addEventListener( 'click', () => { const n = $( '[data-liste]' ).children.length; ganz = true; plan(); $( '[data-liste]' ).children[ n ]?.firstElementChild.focus( { preventScroll: true } ); } );

	$( '[data-alle] button' ).addEventListener( 'click', () => { const k = $( '[data-tabelle]' ).children.length; alles = true; bilanz(); $( '[data-tabelle]' ).children[ k ]?.querySelector( 'a' )?.focus( { preventScroll: true } ); } );

	/* ---------- Teilen, mitnehmen, löschen ---------- */
	$( '[data-bild]' ).addEventListener( 'click', () => {
		const alle = gewertet(), j = saison( alle.at( -1 ) ), l = gewertet( j ), p = summe( l, ich ), v = beide( l ), r = summe( v, sie ), n = l.length;
		window.dctBild( {
			ueber: `Gladbach getippt, Saison ${ name( j ) }`, zahl: zahl( p ), satz: `${ p === 1 ? 'Punkt' : 'Punkte' } aus ${ menge( n, 'Tipp', 'Tipps' ) }${ v.length === n ? `, die Rechnung hat ${ zahl( r ) }` : '' }`, text: `Ich habe ${ n === 1 ? 'ein Spiel' : `${ zahl( n ) } Spiele` } von Gladbach getippt und ${ menge( p, 'Punkt', 'Punkte' ) } geholt. Und du?`, datei: 'gladbach-tippspiel', grafikHoehe: 260,
			grafik: ( c, b, h, f ) => {
				const w = Math.min( b / n, 90 ), z = ( h - 8 ) / 8;
				l.forEach( ( s, i ) => {
					const a = ich( s ), g = s.rechnung ? sie( s ) : 0, x = i * w, br = w - Math.max( 3, w * .14 );
					c.fillStyle = f.GRUEN; c.fillRect( x, 4 * z - a * z, br, a * z );
					c.fillStyle = f.GRAU; c.fillRect( x, 4 * z + 8, br, g * z );
				} );
				c.fillStyle = f.WEISS; c.fillRect( 0, 4 * z + 2, Math.max( w * n - 3, 60 ), 4 );
			},
		} );
	} );
	$( '[data-mit]' ).addEventListener( 'click', () => {
		const url = `${ location.origin }${ location.pathname }#t=${ code( mein ) }`;
		( navigator.clipboard?.writeText( url ) || Promise.reject() ).then( () => { meldung.textContent = 'Der Link ist kopiert. Öffne ihn auf dem anderen Gerät. Wer ihn bekommt, sieht deine Tipps.'; }, () => { meldung.textContent = url; } );
	} );
	$( '[data-leer]' ).addEventListener( 'click', () => {
		const alt = mein;
		mein = new Map();
		merken();
		if ( dran ) lade( dran );
		geloescht = alt; zurueck.hidden = false;
		zurueck.querySelector( 'button' ).focus();
	} );
	zurueck.querySelector( 'button' ).addEventListener( 'click', () => { mein = geloescht || mein; merken(); if ( dran ) lade( dran ); $( '[data-leer]' ).focus(); } );

	const adresse = () => {
		const t = /^#t=([0-9a-z]+)$/.exec( location.hash ), s = am.get( +( /^#spiel-(\d+)$/.exec( location.hash )?.[ 1 ] ?? NaN ) ), neu = t && [ ...lies( t[ 1 ] ) ].filter( ( [ nr, x ] ) => am.has( nr ) && stand( mein.get( nr ) || [] ) !== stand( x ) );
		fremd = neu && neu.length ? new Map( neu ) : null;
		if ( t && ! fremd ) history.replaceState( null, '', location.pathname + location.search );
		$( '[data-fremd]' ).hidden = ! fremd;
		if ( fremd ) $( '[data-fremdsatz]' ).textContent = `In diesem Link ${ fremd.size === 1 ? 'steckt ein Tipp' : `stecken ${ WORT[ fremd.size ] || fremd.size } Tipps` }. ${ mein.size ? 'Hast du ein Spiel hier anders getippt, gilt danach der Tipp aus dem Link.' : 'Gespeichert ist hier davon noch nichts.' }`;
		if ( offen( s ) ) lade( s );
		zeige();
	};
	const fertig = () => { fremd = null; history.replaceState( null, '', location.pathname + location.search ); $( '[data-fremd]' ).hidden = true; };
	$( '[data-nimm]' ).addEventListener( 'click', () => { const n = fremd.size; mein = new Map( [ ...mein, ...fremd ] ); fertig(); merken(); if ( dran ) lade( dran ); if ( hinweis.hidden ) meldung.textContent = n === 1 ? 'Der Tipp ist gespeichert.' : 'Die Tipps sind gespeichert.'; $( '[data-stand]' ).focus( { preventScroll: true } ); } );
	$( '[data-lass]' ).addEventListener( 'click', () => { fertig(); zeige(); ( felder[ 0 ] || $( '[data-stand]' ) ).focus( { preventScroll: true } ); } );
	addEventListener( 'hashchange', adresse );
	addEventListener( 'storage', ( e ) => { if ( e.key === ORT || e.key === null ) { mein = hole(); if ( dran ) lade( dran ); zeige(); } } );
	document.addEventListener( 'visibilitychange', () => { if ( ! document.hidden ) zeige(); } );
	if ( zettel ) { zettel.querySelector( 'fieldset' ).disabled = false; zettel.querySelector( '[data-abgabe] button' ).disabled = false; }
	adresse();
	main.classList.add( 'ist-bereit' );
} )();
