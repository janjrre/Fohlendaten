/* Seite „Ihr schon wieder“: Spieler und Vereine suchen, Zeilen aufklappen und teilen. Die Suche bleibt auf der Seite, gespeichert wird nichts. */
( () => {
	const seite = document.querySelector( '[data-striche]' );
	if ( ! seite ) return;
	const d = JSON.parse( seite.querySelector( 'script' ).textContent ), $ = ( s ) => seite.querySelector( s );
	const liste = $( '[data-liste]' ), anfang = [ ...liste.childNodes ], feld = $( '#g-name' ), wahl = $( '#g-verein' ), status = $( '[role="status"]' ), ruhig = matchMedia( '(prefers-reduced-motion: reduce)' );
	const MONATE = [ 'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember' ], SCHIEF = [ [ 1, -1 ], [ 0, 1.5 ], [ -1, 0 ], [ 1.5, 0 ], [ 0, -1.5 ], [ -.5, 1 ], [ 1, .5 ] ], ZUERST = 20;
	const el = ( name, text = '', klasse = '' ) => { const e = document.createElement( name ); e.textContent = text; if ( klasse ) e.className = klasse; return e; };
	const wort = ( n ) => d.woerter[ n ] ?? String( n ), zahl = ( n ) => String( n ).replace( /\B(?=(\d{3})+$)/g, '.' );
	const reihe = ( t ) => t.length > 1 ? `${ t.slice( 0, -1 ).join( ', ' ) } und ${ t.at( -1 ) }` : t[ 0 ];
	const mal = ( n ) => n === 1 ? 'einmal' : n < 13 ? `${ wort( n ) }mal` : `${ zahl( n ) }-mal`;
	const gross = ( t ) => t[ 0 ].toUpperCase() + t.slice( 1 );

	/* Namen ohne Akzente, einmal mit „ue“ und einmal mit „u“: So findet „Mueller“ wie „Muller“ Gerd Müller. */
	const SONDER = { ø: 'o', ł: 'l', ı: 'i', đ: 'd', ð: 'd', æ: 'ae', ß: 'ss', þ: 'th' };
	const ohne = ( t ) => t.normalize( 'NFKD' ).replace( /[\u0300-\u036f]/g, '' ).toLowerCase().replace( /[øłıđðæßþ]/g, ( z ) => SONDER[ z ] ).replace( /[^a-z0-9]+/g, ' ' ).trim();
	const mitE = ( t ) => ohne( t.normalize( 'NFC' ).replace( /[äöü]/gi, ( z ) => ( { ä: 'ae', ö: 'oe', ü: 'ue' } )[ z.toLowerCase() ] ) );
	const id = ( t ) => mitE( t ).replaceAll( ' ', '-' );
	const AUCH = { Chicharito: 'Javier Hernández' }; // Hier hilft auch der Nachname nicht.
	const leute = d.leute.map( ( [ name, roh ] ) => ( { name, nach: ohne( name ).split( ' ' ).at( -1 ), nachE: mitE( name ).split( ' ' ).at( -1 ), a: ` ${ ohne( `${ name } ${ AUCH[ name ] ?? '' }` ) }`, b: ` ${ mitE( `${ name } ${ AUCH[ name ] ?? '' }` ) }`, tore: Array.from( { length: roh.length / 3 }, ( _, i ) => roh.slice( 3 * i, 3 * i + 3 ) ) } ) );
	const heute = ( t ) => d.vereine[ d.spiele[ t[ 0 ] ][ 1 ] ][ 3 ];
	const offen = new WeakMap();

	/* Dieselben Sätze schreibt inc/gegenspieler.php. */
	const art = ( s ) => [ 'n', 'u', 's' ][ Math.sign( s[ 3 ] - s[ 4 ] ) + 1 ];
	const striche = ( tore ) => {
		const aus = el( 'span', '', 'striche__bild' );
		for ( let b = 0; b * 5 < tore.length; b++ ) {
			aus.insertAdjacentHTML( 'beforeend', `<svg viewBox="0 0 46 40" aria-hidden="true" focusable="false">${ tore.slice( b * 5, b * 5 + 5 ).map( ( t, i ) => {
				const [ x, y ] = SCHIEF[ ( b * 4 + i ) % 7 ], [ x1, y1, x2, y2 ] = linie( i, x, y );
				return `<path class="ist-${ art( d.spiele[ t[ 0 ] ] ) }" d="M${ x1 } ${ y1 }L${ x2 } ${ y2 }"/>`;
			} ).join( '' ) }</svg>` );
		}
		return aus;
	};
	const linie = ( i, x, y ) => i === 4 ? [ 3, 29 + x, 43, 11 + y ] : [ 8 + i * 10 + x, 4 - y / 2, 8 + i * 10 + y, 36 + x / 2 ];
	const jahr = ( t ) => Math.floor( d.spiele[ t[ 0 ] ][ 0 ] / 1e4 );
	const fuer = ( tore ) => reihe( [ ...new Set( tore.map( ( t ) => d.vereine[ d.spiele[ t[ 0 ] ][ 1 ] ][ 0 ] ) ) ] );
	const wo = ( tore ) => { const von = jahr( tore[ 0 ] ), bis = jahr( tore.at( -1 ) ); return `${ fuer( tore ) }, ${ von === bis ? von : `${ von }${ bis - von > 1 ? ' bis ' : ' und ' }${ bis }` }`; };
	const satz = ( tore ) => {
		const z = { s: 0, u: 0, n: 0 };
		new Set( tore.map( ( t ) => t[ 0 ] ) ).forEach( ( nr ) => z[ art( d.spiele[ nr ] ) ]++ );
		const n = z.s + z.u + z.n, alle = n === 2 ? 'beide' : `alle ${ wort( n ) }`;
		if ( n === 1 ) return z.s ? 'Gladbach hat das Spiel trotzdem gewonnen.' : z.u ? 'Das Spiel ging unentschieden aus.' : 'Gladbach hat das Spiel verloren.';
		const vorn = `Er traf in ${ wort( n ) } Spielen. `;
		if ( z.s === n ) return `${ vorn }Gladbach hat trotzdem ${ alle } gewonnen.`;
		if ( z.u === n ) return `${ vorn }${ gross( alle ) } gingen unentschieden aus.`;
		if ( z.n === n ) return `${ vorn }Gladbach hat ${ alle } verloren.`;
		return `${ vorn }Gladbach ${ reihe( [ z.s && `gewann ${ mal( z.s ) }`, z.u && `spielte ${ mal( z.u ) } unentschieden`, z.n && `verlor ${ mal( z.n ) }` ].filter( Boolean ) ) }.`;
	};
	const minute = ( [ , m, a ] ) => { const ende = a & 2 ? 45 : a & 4 ? 120 : 90; return m > ende ? `${ ende }.+${ m - ende }` : `${ m }.`; };
	const minuten = ( tore ) => {
		const elfer = tore.filter( ( t ) => t[ 2 ] & 1 ).length;
		return `${ tore.length > 1 ? 'Tore' : 'Tor' } in der ${ reihe( tore.map( minute ) ) } Minute${ elfer ? tore.length === 1 ? ', Elfmeter' : `, davon ${ elfer === 1 ? 'ein' : wort( elfer ) } Elfmeter` : '' }`;
	};
	const spiele = ( tore ) => {
		const je = new Map(), ol = el( 'ol' );
		tore.forEach( ( t ) => je.set( t[ 0 ], [ ...( je.get( t[ 0 ] ) ?? [] ), t ] ) );
		[ ...je ].reverse().forEach( ( [ nr, teil ] ) => {
			const s = d.spiele[ nr ], wie = `${ s[ 3 ] }:${ s[ 4 ] }`, v = d.vereine[ s[ 1 ] ], li = el( 'li' ), rechts = el( 'span' ), von = Math.floor( s[ 0 ] / 1e4 ) - ( s[ 0 ] % 1e4 < 701 || ( s[ 5 ] === 'DFB-Pokal' && s[ 0 ] > 19700700 && s[ 0 ] < 19700901 ) ? 1 : 0 ), wer = el( d.adresse ? 'a' : 'span', '' );
			if ( d.adresse ) { wer.href = `${ d.adresse }${ von }-${ String( ( von + 1 ) % 100 ).padStart( 2, '0' ) }/${ s[ 6 ] }/`; wer.append( el( 'span', `${ wie } `, 'screen-reader-text' ) ); }
			wer.append( v[ s[ 2 ] ? 1 : 2 ] );
			rechts.append( wer, ' ', el( 'small', `${ s[ 5 ] ? `${ s[ 5 ] }, ` : '' }${ s[ 0 ] % 100 }.\u00a0${ MONATE[ Math.floor( s[ 0 ] / 100 ) % 100 - 1 ] } ${ Math.floor( s[ 0 ] / 1e4 ) }, ${ minuten( teil ) }` ) );
			li.append( el( 'b', wie, `ist-${ art( s ) }` ), rechts );
			ol.append( li );
		} );
		return ol;
	};
	const knopf = ( text, name ) => { const k = el( 'button', text ); k.type = 'button'; k.dataset[ name ] = ''; return k; };
	const zeile = ( name, tore ) => {
		const aussen = el( 'details', '', 'striche__mann' ), kopf = el( 'summary' ), b = el( 'b', tore.length ), wer = el( 'span', '', 'striche__wer' ), alle = leute.find( ( l ) => l.name === name ).tore.length;
		aussen.id = id( name );
		aussen.dataset.name = name;
		b.append( el( 'span', ` ${ tore.length === 1 ? 'Tor' : 'Tore' }:`, 'screen-reader-text' ) );
		wer.append( el( 'strong', name ), ' ', el( 'small', `${ wo( tore ) }${ alle > tore.length ? `, insgesamt ${ alle } Tore` : '' }` ) );
		kopf.append( b, ' ', wer, striche( tore ) );
		aussen.append( kopf );
		offen.set( aussen, { name, tore } );
		return aussen;
	};
	/* Was in einer Zeile steht, entsteht erst beim Aufklappen. */
	const fuelle = ( aussen ) => {
		if ( aussen.querySelector( 'summary + div' ) ) return;
		const { name, tore } = offen.get( aussen ), innen = el( 'div' ), p = el( 'p', satz( tore ) ), k = el( 'p', '', 'striche__teilen mit-js' );
		if ( d.gladbacher[ name ] ) { const a = el( 'a', 'Er war selbst Gladbacher' ); a.href = d.gladbacher[ name ]; p.append( ' ', a ); }
		k.append( knopf( 'Als Bild teilen', 'bild' ), ' ', knopf( 'Link kopieren', 'link' ) );
		innen.append( p, spiele( tore ), k );
		aussen.append( innen );
	};

	let alles = false, merker = 0;
	const verein = () => wahl.value ? d.vereine.find( ( v ) => id( v[ 3 ] ) === wahl.value )?.[ 3 ] ?? '' : '';
	const zeige = ( nur = '' ) => {
		const v = verein(), frage = feld.value.trim(), a = ohne( frage ), b = mitE( frage );
		clearTimeout( merker );
		if ( ! v && ! nur && a.length < 2 ) {
			liste.replaceChildren( ...anfang );
			status.textContent = '';
			return;
		}
		const suche = ( passt ) => leute.flatMap( ( l ) => {
			const tore = ! passt( l ) ? [] : v ? l.tore.filter( ( t ) => heute( t ) === v ) : l.tore;
			return tore.length ? [ [ l.name, tore ] ] : [];
		} );
		// Jedes Wort muss am Anfang eines Namens stehen, die Reihenfolge ist egal. Ab vier Buchstaben reicht auch ein Stück aus der Mitte.
		const worte = ( t, q ) => q.split( ' ' ).every( ( w ) => t.includes( ` ${ w }` ) ) || ( a.length > 3 && t.includes( q ) );
		let da = suche( ( l ) => nur ? l.name === nur : a.length < 2 || worte( l.a, a ) || worte( l.b, b ) ), verwandt = false;
		// „Reinhard Libuda“ steht als Stan in der Liste: Passt der ganze Name nicht, hilft der Nachname.
		if ( ! da.length && ! nur && a.includes( ' ' ) ) {
			for ( const i of [ -1, 0 ] ) if ( ! da.length ) da = suche( ( l ) => l.nach.length > 2 && ( a.split( ' ' ).at( i ) === l.nach || b.split( ' ' ).at( i ) === l.nachE ) );
			verwandt = da.length > 0;
		}
		if ( v ) da.sort( ( x, y ) => y[ 1 ].length - x[ 1 ].length );
		const zeilen = ( alles ? da : da.slice( 0, ZUERST ) ).map( ( x ) => zeile( ...x ) );
		liste.replaceChildren( ...zeilen );
		if ( da.length > zeilen.length ) { const k = knopf( `Alle ${ zahl( da.length ) } zeigen`, 'alle' ); liste.append( k ); }
		const summe = da.reduce( ( s, x ) => s + x[ 1 ].length, 0 ), fund = v ? d.vereine.find( ( x ) => x[ 0 ] === v )[ 1 ].slice( 6 ) : '';
		const text = nur ? '' : ! da.length ? ( v ? `So einen Torschützen gab es für ${ fund } nicht.` : 'Dazu finden wir keinen Torschützen. Versuch es nur mit dem Nachnamen.' ) : verwandt ? `So finden wir niemanden, aber ${ da.length === 1 ? 'einen' : wort( da.length ) } Spieler mit demselben Nachnamen.` : a.length > 1 ? `${ zahl( da.length ) } Spieler gefunden, zusammen ${ zahl( summe ) } ${ summe === 1 ? 'Tor' : 'Tore' }.` : `Für ${ fund } ${ da.length === 1 ? `traf nur ein Spieler, und der ${ summe === 1 ? 'nur ' : '' }` : `trafen ${ zahl( da.length ) } Spieler, zusammen ` }${ mal( summe ) }.`;
		// Erst ansagen, wenn das Tippen ruht.
		merker = setTimeout( () => { status.textContent = text; }, frage ? 350 : 0 );
	};
	const adresse = ( raute ) => history.replaceState( { eigen: 1 }, '', raute || location.pathname + location.search );
	const link = ( r ) => location.origin + location.pathname + location.search + r;

	feld.addEventListener( 'input', () => { alles = false; zeige(); } );
	feld.form.addEventListener( 'submit', ( e ) => e.preventDefault() );
	wahl.addEventListener( 'change', () => { alles = false; zeige(); adresse( wahl.value && `#verein-${ wahl.value }` ); } );
	liste.addEventListener( 'toggle', ( e ) => {
		const t = e.target;
		if ( ! t.dataset.name ) return;
		if ( t.open ) { if ( offen.has( t ) ) fuelle( t ); adresse( `#${ t.id }` ); } else if ( location.hash === `#${ t.id }` ) adresse( wahl.value && `#verein-${ wahl.value }` );
	}, true );
	liste.addEventListener( 'click', ( e ) => {
		const k = e.target.closest( 'button' );
		if ( ! k ) return;
		if ( 'alle' in k.dataset ) { const n = liste.querySelectorAll( 'details' ).length; alles = true; zeige(); liste.querySelectorAll( 'summary' )[ n ]?.focus(); return; }
		const aussen = k.closest( 'details' ), name = aussen.dataset.name, { tore } = leute.find( ( l ) => l.name === name );
		if ( 'link' in k.dataset ) ( navigator.clipboard?.writeText( link( `#${ aussen.id }` ) ) ?? Promise.reject() ).then( () => sage( k, 'Der Link ist kopiert.' ), () => sage( k, link( `#${ aussen.id }` ) ) );
		else teile( k, name, tore );
	} );
	const sage = ( k, text ) => { let p = k.parentElement.querySelector( '[role="status"]' ); if ( ! p ) { p = el( 'span' ); p.setAttribute( 'role', 'status' ); k.parentElement.append( p ); } setTimeout( () => { p.textContent = text; }, 50 ); };

	/* Das Bild zum Teilen: ein Bierdeckel mit allen Strichen. */
	const teile = async ( k, name, tore ) => {
		const n = tore.length, r = `#${ id( name ) }`, text = `${ name } traf ${ mal( n ) } gegen Gladbach.`;
		const ging = await window.dctBild?.( {
			ueber: name, zahl: `${ n } ${ n === 1 ? 'Tor' : 'Tore' }`, satz: `gegen Gladbach, für ${ fuer( tore ) }`, text: `${ text } ${ satz( tore ) }`, url: link( r ), datei: `gegen-gladbach-${ id( name ) }`, farbe: '#fff', grafikHoehe: 520,
			alt: `Strichliste mit ${ n } ${ n === 1 ? 'Strich' : 'Strichen' } auf einem Bierdeckel`,
			grafik: ( c, br, h ) => {
				const b = Math.ceil( n / 5 ), quer = Math.min( b, b > 4 ? 3 : 2 ), hoch = Math.ceil( b / quer ), g = Math.min( ( h - 130 ) / ( hoch * 46 ), 440 / ( quer * 52 ) ), seiteLang = h - 30;
				const kasten = ( lang, rund ) => { c.beginPath(); if ( c.roundRect ) c.roundRect( -lang / 2, -lang / 2, lang, lang, rund ); else c.rect( -lang / 2, -lang / 2, lang, lang ); };
				c.save();
				c.translate( br / 2, h / 2 );
				c.rotate( -.06 );
				c.fillStyle = '#fff';
				kasten( seiteLang, 44 ); c.fill();
				c.strokeStyle = '#00803c'; c.lineWidth = 7;
				kasten( seiteLang - 36, 30 ); c.stroke();
				// Weniger als fünf Striche füllen das Bündel nicht, sie rücken in die Mitte.
				c.translate( -( quer * 52 - 6 ) * g / 2 + ( n < 5 ? ( 20 - 5 * n ) * g : 0 ), -( hoch * 46 - 6 ) * g / 2 );
				c.lineWidth = 4.5 * g; c.lineCap = 'round';
				tore.forEach( ( t, j ) => {
					const q = Math.floor( j / 5 ), [ x, y ] = SCHIEF[ ( q * 4 + j % 5 ) % 7 ], [ x1, y1, x2, y2 ] = linie( j % 5, x, y ), dx = q % quer * 52, dy = Math.floor( q / quer ) * 46;
					c.strokeStyle = { s: '#00803c', u: '#7b8b83', n: '#0a1210' }[ art( d.spiele[ t[ 0 ] ] ) ];
					c.beginPath(); c.moveTo( ( x1 + dx ) * g, ( y1 + dy ) * g ); c.lineTo( ( x2 + dx ) * g, ( y2 + dy ) * g ); c.stroke();
				} );
				c.restore();
			},
		} );
		if ( ! ging ) sage( k, 'Das Bild ließ sich in deinem Browser nicht erstellen. Der Link funktioniert.' );
	};

	/* „#klaus-allofs“ klappt seine Zeile auf, „#verein-koeln“ zeigt alle Schützen von Köln. */
	const lesen = () => {
		const r = decodeURIComponent( location.hash.slice( 1 ) );
		if ( ! r ) return;
		if ( r.startsWith( 'verein-' ) ) {
			const v = r.slice( 7 );
			if ( ! [ ...wahl.options ].some( ( o ) => o.value === v ) ) return;
			feld.value = ''; wahl.value = v; alles = false;
			zeige();
			$( '.striche__liste' ).scrollIntoView( { block: 'start' } );
			return;
		}
		const wer = leute.find( ( l ) => id( l.name ) === r );
		if ( ! wer ) return;
		feld.value = ''; wahl.value = '';
		const steht = anfang.flatMap( ( n ) => n.nodeType === 1 ? [ n, ...n.querySelectorAll( 'details' ) ] : [] ).find( ( n ) => n.dataset.name === wer.name );
		zeige( steht ? '' : wer.name );
		const ziel = steht ?? liste.querySelector( 'details' );
		const mehr = ziel.parentElement.closest( 'details' );
		if ( mehr ) mehr.open = true;
		if ( offen.has( ziel ) ) fuelle( ziel );
		ziel.open = true;
		ziel.scrollIntoView( { block: 'start', behavior: ruhig.matches ? 'auto' : 'smooth' } );
	};
	lesen();
	addEventListener( 'hashchange', lesen );
	seite.classList.add( 'ist-bereit' );
} )();
