/* „Heißt einer wie du?“: sucht den getippten Namen unter allen Gladbachern. Der Name verlässt den Browser nicht und wird nicht gespeichert. */
( () => {
	const main = document.querySelector( '.heisst' ), kopf = main?.querySelector( '[data-heisst]' );
	if ( ! kopf ) return;
	const d = JSON.parse( kopf.querySelector( 'script' ).textContent ), $ = ( s ) => kopf.querySelector( s );
	const feld = $( 'input' ), aus = $( '.heisst__ergebnis' ), status = $( '[role="status"]' ), wand = [ ...main.querySelectorAll( '.heisst__wand [data-name]' ) ];
	const WORT = 'null ein zwei drei vier fünf sechs sieben acht neun zehn elf zwölf'.split( ' ' ), wort = ( n ) => WORT[ n ] || String( n ), gross = ( t ) => t[ 0 ].toUpperCase() + t.slice( 1 );
	const reihe = ( t ) => t.length > 1 ? `${ t.slice( 0, -1 ).join( ', ' ) } und ${ t.at( -1 ) }` : t[ 0 ];
	const el = ( name, text, klasse ) => { const e = document.createElement( name ); if ( text ) e.textContent = text; if ( klasse ) e.className = klasse; return e; };

	/* ---------- Namen vergleichen ---------- */
	const schlicht = ( t ) => t.toLowerCase().replace( /ß/g, 'ss' ).replace( /ø/g, 'o' ).replace( /ł/g, 'l' ).replace( /đ/g, 'd' ).normalize( 'NFD' ).replace( /[\u0300-\u036f]/g, '' ).replace( /[^a-z -]/g, '' ).replace( /\s+/g, ' ' ).trim();
	// Was gleich klingt, bekommt dieselbe Form: Stefan und Stephan, Thorsten und Torsten, Jörg und Joerg.
	const klang = ( t ) => schlicht( t ).replace( /ae|oe|ue/g, ( z ) => z[ 0 ] ).replace( /ph/g, 'f' ).replace( /ch(?=r)/g, 'k' ).replace( /c(?![eihy])/g, 'k' ).replace( /([^cs])h/g, '$1' ).replace( /ie/g, 'i' ).replace( /ei/g, 'ai' ).replace( /[yj]/g, 'i' ).replace( /w/g, 'v' ).replace( /(.)\1+/g, '$1' );
	// Karl Heinz, Karl-Heinz und Karlheinz sind derselbe Name.
	const DOPPEL = /^(karl|hans|heinz|klaus|franz|ernst)[ -]?(heinz|dieter|georg|jorg|joerg|jurgen|juergen|peter|josef|werner|joachim|gunter|gunther|guenter|guenther)$/;
	const teile = ( t ) => t.replace( DOPPEL, '$1 $2' ).split( /[ -]/ ).filter( Boolean ), eng = ( t ) => klang( teile( schlicht( t ) ).join( ' ' ) ).replace( / /g, '' ), umlaut = ( t ) => t.replace( /ae|oe|ue/g, ( z ) => z[ 0 ] );
	const ruf = new Map( Object.entries( d.ruf ).map( ( [ kurz, lang ] ) => [ klang( kurz ), lang ] ) );
	const leute = d.leute.map( ( x ) => { const vor = x[ 0 ].split( ' ' )[ 0 ]; return { voll: x[ 0 ], vor, nach: x[ 1 ], zeit: x[ 2 ], amt: x[ 3 ], stelle: x[ 4 ], spiele: x[ 5 ], url: x[ 6 ] && d.heim + x[ 6 ], s: schlicht( vor ), k: eng( vor ), teile: teile( schlicht( vor ) ), n: umlaut( schlicht( x[ 1 ] ) ), v: schlicht( x[ 0 ] ) }; } );
	const dazu = d.dazu.map( ( x ) => ( { voll: x[ 0 ], vor: x[ 0 ].split( ' ' )[ 0 ], zeit: x[ 1 ], url: x[ 2 ] && d.heim + x[ 2 ], k: klang( x[ 0 ].split( ' ' )[ 0 ] ), v: schlicht( x[ 0 ] ), n: umlaut( schlicht( x[ 0 ].split( ' ' ).slice( 1 ).join( ' ' ) ) ), stelle: -1 } ) );
	const sippen = d.sippen.map( ( [ name, m, w ] ) => ( { name, m, w, mk: m.map( klang ), wk: w.map( klang ), ms: m.map( schlicht ) } ) );
	const abstand = ( a, b ) => {
		let z = [ ...Array( b.length + 1 ).keys() ];
		for ( let i = 1; i <= a.length; i++ ) { const n = [ i ]; for ( let j = 1; j <= b.length; j++ ) n[ j ] = Math.min( z[ j ] + 1, n[ j - 1 ] + 1, z[ j - 1 ] + ( a[ i - 1 ] === b[ j - 1 ] ? 0 : 1 ) ); z = n; }
		return z[ b.length ];
	};
	const sortiert = ( l ) => l.slice().sort( ( a, b ) => b.spiele - a.spiele );
	const suche = ( text ) => {
		const s = schlicht( text ), w = s.split( ' ' ), zwei = w.slice( 0, 2 ).join( '-' ), doppelt = w.length > 1 && ! leute.some( ( x ) => x.v === s ) && ( DOPPEL.test( zwei ) || leute.some( ( x ) => x.teile.length > 1 && x.k === eng( zwei ) ) );
		const vor = doppelt ? zwei : w[ 0 ], nach = umlaut( w.slice( doppelt ? 2 : 1 ).join( ' ' ) ), um = umlaut( s ), k = eng( vor ), stuecke = teile( vor ), lang = ( ruf.get( k ) ?? [] ).map( klang );
		if ( vor.length < 2 ) return null;
		const ganz = leute.filter( ( x ) => x.v === s && nach ), exakt = leute.filter( ( x ) => x.s === vor ), schon = new Set( exakt );
		const fast = leute.filter( ( x ) => ! schon.has( x ) && ( x.k === k || x.teile.length > 1 && x.teile.some( ( t ) => klang( t ) === k ) || stuecke.length > 1 && stuecke.some( ( t ) => klang( t ) === x.k ) || lang.some( ( t ) => t === klang( x.vor ) || x.teile.length > 1 && x.teile.some( ( y ) => klang( y ) === t ) ) ) );
		fast.forEach( ( x ) => schon.add( x ) );
		const ks = new Set( [ ...stuecke.map( klang ), ...lang ] ), sippe = sippen.filter( ( x ) => [ ...x.mk, ...x.wk ].some( ( t ) => ks.has( t ) ) ).map( ( x ) => ( { ...x, frau: x.w.some( ( t ) => schlicht( t ) === vor ) || ! x.mk.some( ( t ) => ks.has( t ) ), da: leute.filter( ( l ) => ! schon.has( l ) && l.teile.some( ( t ) => x.ms.includes( t ) ) ) } ) ).filter( ( x ) => x.da.length );
		// „De Jong“ steht als ein Wort in der Liste, deshalb zählt auch die ganze Eingabe als Nachname.
		const nachname = leute.filter( ( x ) => x.v !== s && x.n && x.n !== x.s && ( x.n === um || nach && x.n === nach || x.n.includes( ' ' ) && um.length > 3 && x.n.split( ' ' ).includes( um ) ) ), andere = dazu.filter( ( x ) => x.k === k || x.n === um );
		const nah = exakt.length || fast.length || sippe.length || nachname.length || andere.length ? [] : [ ...new Map( leute.map( ( x ) => [ x.vor, abstand( vor, x.s ) ] ) ) ].sort( ( a, b ) => a[ 1 ] - b[ 1 ] ).filter( ( x, _, l ) => x[ 1 ] <= Math.max( 1, Math.floor( vor.length / 3 ) ) && x[ 1 ] === l[ 0 ][ 1 ] ).slice( 0, 3 ).map( ( x ) => x[ 0 ] );
		const anfang = [ ...new Set( leute.filter( ( x ) => x.s[ 0 ] === vor[ 0 ] ).map( ( x ) => x.vor ) ) ];
		return { s, vor, ganz, exakt: [ ...ganz, ...sortiert( exakt ).filter( ( x ) => ! ganz.includes( x ) ) ], fast: sortiert( fast ), sippe, nachname: sortiert( nachname ), andere, nah, anfang, name: exakt[ 0 ]?.vor ?? text.trim().split( /\s+/ ).slice( 0, doppelt ? 2 : 1 ).map( gross ).join( ' ' ) };
	};

	/* ---------- Gesichter: ein Bild für alle, damit keine Anfrage verrät, welcher Name gefragt war ---------- */
	let bogen = null;
	const bemale = ( g ) => {
		const [ url, spalten, zeilen ] = d.bogen, n = +g.dataset.stelle;
		g.textContent = '';
		g.classList.remove( 'gesicht--ohne' );
		g.style.backgroundImage = `url("${ url }")`;
		g.style.backgroundSize = `${ spalten * 100 }% ${ zeilen * 100 }%`;
		g.style.backgroundPosition = `${ n % spalten / ( spalten - 1 ) * 100 }% ${ zeilen > 1 ? Math.floor( n / spalten ) / ( zeilen - 1 ) * 100 : 0 }%`;
	};
	const holeBogen = () => {
		if ( bogen || ! d.bogen ) return;
		bogen = new Image();
		bogen.onload = () => { bogen.fertig = true; kopf.querySelectorAll( '[data-stelle]' ).forEach( bemale ); };
		bogen.src = d.bogen[ 0 ];
	};
	const mann = ( x ) => {
		const li = el( 'li' ), g = el( 'span', ( x.nach || x.voll )[ 0 ].toUpperCase(), 'gesicht gesicht--ohne' ), wer = el( 'div' ), name = el( x.url ? 'a' : 'b', x.voll );
		g.setAttribute( 'aria-hidden', 'true' );
		if ( x.stelle >= 0 && d.bogen ) { g.dataset.stelle = x.stelle; if ( bogen?.fertig ) bemale( g ); }
		if ( x.url ) name.href = x.url;
		wer.append( name, el( 'small', x.amt ? `${ x.zeit }, ${ x.amt }` : x.zeit ) );
		li.append( g, wer );
		return li;
	};
	const gruppe = ( titel, wen ) => { const u = el( 'ul', '', 'heisst__leute' ); u.append( ...wen.map( mann ) ); return titel ? [ el( 'h3', titel ), u ] : [ u ]; };

	/* ---------- Ergebnis ---------- */
	const satz = ( r ) => {
		const n = r.exakt.length, f = r.fast.length, m = r.nachname.length, wie = ( x, art = '' ) => x === 1 ? `ein ${ art }Gladbacher` : `${ wort( x ) } ${ art }Gladbacher`;
		if ( r.ganz.length ) return 'So heißt schon einer.';
		if ( n ) return `Du heißt wie ${ wie( n ) }.`;
		if ( f ) return `Du heißt fast wie ${ wie( f ) }.`;
		if ( m ) return `Mit Nachnamen heißt du wie ${ wie( m ) }.`;
		if ( r.andere.length ) { const gleich = r.andere.filter( ( x ) => schlicht( x.vor ) === r.vor || x.n === umlaut( r.s ) ); return `Du heißt ${ gleich.length ? '' : 'fast ' }wie ${ reihe( ( gleich.length ? gleich : r.andere ).slice( 0, 3 ).map( ( x ) => x.voll ) ) }.`; }
		return 'So hieß noch kein Gladbacher.';
	};
	const sippeText = ( x, r ) => x.frau ? `${ r.name } ist die weibliche Form von ${ x.name }.` : klang( x.name ) === klang( r.vor ) ? ( new Set( x.da.map( ( l ) => l.vor ) ).size === 1 ? `Auch dieser Name ist aus ${ x.name } geworden.` : `Auch diese Namen sind aus ${ x.name } geworden.` ) : `${ r.name } kommt von ${ x.name }${ x.da.every( ( l ) => l.vor === x.name ) ? '' : ( new Set( x.da.map( ( l ) => l.vor ) ).size === 1 ? ', so wie dieser Name auch' : ', so wie diese Namen auch' ) }.`;
	const FRAUEN = `Von den Frauen kennen wir erst ${ d.frauen } Namen.`;
	let jetzt = null, merker = 0;
	const zeige = ( sagen = true ) => {
		const r = jetzt = suche( feld.value );
		clearTimeout( merker );
		main.classList.toggle( 'hat-namen', !! r );
		const k = r && klang( r.vor ), treffer = new Set( r ? [ ...r.exakt, ...r.fast ].map( ( x ) => x.vor ) : [] ), sippe = new Set( r ? r.sippe.flatMap( ( x ) => x.da.map( ( l ) => l.vor ) ) : [] );
		wand.forEach( ( x ) => { x.classList.toggle( 'ist-treffer', treffer.has( x.dataset.name ) ); x.classList.toggle( 'ist-sippe', sippe.has( x.dataset.name ) ); } );
		aus.hidden = ! r;
		if ( ! r ) { aus.replaceChildren(); status.textContent = ''; return; }
		holeBogen();
		const kinder = [ el( 'h2', satz( r ) ) ];
		if ( r.exakt.length ) kinder.push( ...gruppe( '', r.exakt ) );
		if ( r.fast.length ) kinder.push( ...gruppe( r.exakt.length ? 'Fast genauso' : '', r.fast ) );
		if ( r.nachname.length ) kinder.push( ...gruppe( r.exakt.length || r.fast.length ? 'Mit Nachnamen' : '', r.nachname ) );
		const allein = ! r.exakt.length && ! r.fast.length && ! r.nachname.length && r.andere.length;
		if ( allein ) kinder.push( ...gruppe( '', r.andere ) );
		r.sippe.forEach( ( x ) => {
			kinder.push( el( 'h3', r.exakt.length || r.fast.length || allein ? 'Derselbe Name, andere Form' : `Aber ${ wort( x.da.length ) } Verwandte${ x.da.length === 1 ? 'r' : '' }` ), el( 'p', sippeText( x, r ) + ( x.frau && ! r.andere.length && ! r.exakt.length && ! r.fast.length ? ` ${ FRAUEN }` : '' ) ) );
			const u = el( 'ul', '', 'heisst__formen' ), formen = new Map();
			x.da.forEach( ( l ) => formen.set( l.vor, [ ...formen.get( l.vor ) ?? [], l ] ) );
			[ ...formen ].sort( ( a, b ) => b[ 1 ].length - a[ 1 ].length ).forEach( ( [ form, wer ] ) => {
				const li = el( 'li' );
				li.append( el( 'b', form ), ' ' );
				sortiert( wer ).forEach( ( l, i ) => { const a = el( l.url ? 'a' : 'span', l.nach || 'ohne Nachnamen' ); if ( l.url ) a.href = l.url; li.append( i ? ', ' : '', a ); } );
				u.append( li );
			} );
			kinder.push( u );
		} );
		if ( r.andere.length && ! allein ) kinder.push( ...gruppe( 'Und sonst', r.andere ) );
		if ( kinder.length === 1 ) {
			const p = el( 'p' ), l = r.nah.length ? r.nah : [];
			if ( l.length ) { p.append( 'Am nächsten kommt dir ' ); l.forEach( ( n, i ) => { const b = el( 'button', n ); b.type = 'button'; b.dataset.probe = ''; p.append( i ? ( i === l.length - 1 ? ' oder ' : ', ' ) : '', b ); } ); p.append( `. ${ FRAUEN }` ); }
			else p.append( r.anfang.length ? `Mit ${ r.vor[ 0 ].toUpperCase() } ${ r.anfang.length === 1 ? 'fängt bisher nur' : r.anfang.length > 5 ? 'fangen unter anderem' : 'fangen bisher' } ${ reihe( r.anfang.slice( 0, 5 ) ) } an. ${ FRAUEN }` : `Mit ${ r.vor[ 0 ].toUpperCase() } fing überhaupt noch keiner an. ${ FRAUEN }` );
			kinder.push( p );
		}
		const knoepfe = el( 'p', '', 'heisst__teilen' );
		[ [ 'bild', 'Als Bild teilen' ], [ 'link', 'Link kopieren' ] ].forEach( ( [ was, text ] ) => { const b = el( 'button', text ); b.type = 'button'; b.dataset[ was ] = ''; knoepfe.append( b, ' ' ); } );
		knoepfe.append( el( 'span', '', 'heisst__sagt' ) );
		aus.replaceChildren( ...kinder, knoepfe );
		if ( sagen ) merker = setTimeout( () => { const l = [ ...r.exakt, ...r.fast, ...r.nachname ].slice( 0, 4 ).map( ( x ) => x.voll ); status.textContent = satz( r ) + ( l.length ? ` ${ reihe( l ) }.` : '' ); }, 700 );
	};
	const link = () => `${ location.origin }${ location.pathname }${ location.search }#${ encodeURIComponent( feld.value.trim() ) }`;
	const teile2 = async () => {
		const r = jetzt, wer = r.exakt.length ? r.exakt : r.fast.length ? r.fast : r.nachname, n = wer.length;
		const text = n || r.andere.length ? satz( r ).replace( /^Du heißt/, 'Ich heiße' ).replace( /^Mit Nachnamen heißt du/, 'Mit Nachnamen heiße ich' ) : 'So hieß noch kein Gladbacher.';
		const ging = await window.dctBild?.( {
			ueber: 'Heißt bei Gladbach einer wie ich?', zahl: n && r.nachname === wer ? wer[ 0 ].nach || r.name : r.name, satz: text.replace( /\.$/, '' ), text: `${ r.name }: ${ text }`, url: link(), datei: `vorname-${ r.vor }`, farbe: n ? undefined : '#fff', grafikHoehe: n ? 470 : 20,
			alt: `${ r.name }: ${ text }${ n ? ` ${ reihe( wer.slice( 0, 12 ).map( ( x ) => x.voll ) ) }.` : '' }`,
			grafik: ( c, b, h, f ) => {
				const l = wer.slice( 0, 12 ).map( ( x ) => r.nachname === wer ? x.vor : x.nach || x.vor ), spalten = l.length > 6 ? 2 : 1, zeilen = Math.ceil( l.length / spalten );
				let g = Math.min( 110, h / Math.max( 1, zeilen ) * .98 );
				c.font = `900 ${ g }px Sofia`;
				const breit = Math.max( 1, ...l.map( ( x ) => c.measureText( x ).width ) ), passt = ( b - 30 ) / spalten - 20;
				if ( breit > passt ) g *= passt / breit;
				c.font = `900 ${ g }px Sofia`; c.fillStyle = f.MATT;
				l.forEach( ( x, i ) => c.fillText( x, Math.floor( i / zeilen ) * b / spalten, ( i % zeilen + .85 ) * Math.min( g * 1.08, h / zeilen ) ) );
			},
		} );
		if ( ! ging ) aus.querySelector( '.heisst__sagt' ).textContent = 'Das Bild ließ sich in deinem Browser nicht erstellen. Der Link funktioniert.';
	};
	const setze = ( name ) => { feld.value = name; zeige(); };
	const ausAdresse = () => {
		let name = '';
		try { name = decodeURIComponent( location.hash.slice( 1 ) ); } catch { /* kaputte Adresse */ }
		if ( ! /^[\p{L}][\p{L}' -]{1,39}$/u.test( name ) || document.getElementById( name ) ) return;
		setze( name );
	};

	feld.addEventListener( 'input', () => zeige() );
	kopf.querySelector( 'form' ).addEventListener( 'submit', ( e ) => { e.preventDefault(); feld.blur(); } );
	kopf.addEventListener( 'click', ( e ) => {
		const k = e.target.closest( 'button' );
		if ( ! k ) return;
		if ( 'probe' in k.dataset ) { setze( k.textContent ); if ( ! k.isConnected ) feld.focus( { preventScroll: true } ); }
		if ( 'link' in k.dataset ) { const s = aus.querySelector( '.heisst__sagt' ); ( navigator.clipboard?.writeText( link() ) ?? Promise.reject() ).then( () => { s.textContent = 'Der Link ist kopiert.'; }, () => { s.textContent = link(); } ); }
		if ( 'bild' in k.dataset ) teile2();
	} );
	// Ein Tipp auf einen Namen im großen Bild setzt ihn oben ein. Mit der Tastatur geht dasselbe über das Feld.
	main.querySelector( '.heisst__wand' ).addEventListener( 'click', ( e ) => {
		const n = e.target.closest( '[data-name]' );
		if ( ! n ) return;
		setze( n.dataset.name );
		kopf.querySelector( 'form' ).scrollIntoView( { behavior: matchMedia( '(prefers-reduced-motion:reduce)' ).matches ? 'auto' : 'smooth', block: 'start' } );
	} );
	addEventListener( 'hashchange', ausAdresse );
	main.classList.add( 'ist-bereit' );
	if ( feld.value ) zeige( false );
	ausAdresse();
} )();
