/* Seite „Das hatten wir schon mal“: zwei Spielzeiten wählen und Spiel für Spiel vergleichen. Die Wahl steht nur in der Adresse, gespeichert wird nichts. */
( () => {
	const seite = document.querySelector( '[data-zwilling]' );
	if ( ! seite ) return;
	const d = JSON.parse( seite.querySelector( 'script' ).textContent ), $ = ( s ) => seite.querySelector( s ), $$ = ( s ) => [ ...seite.querySelectorAll( s ) ];
	const regler = $( 'input[type="range"]' ), status = $( '[role="status"]' ), feld = $( '.zwilling__bild' ), ruhig = matchMedia( '(prefers-reduced-motion: reduce)' );
	const MONATE = [ 'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember' ], ART = [ 'n', 'u', 's' ];
	const alle = new Map( d.saisons.map( ( s ) => {
		s.spiele = s.p.map( ( platz, i ) => { const [ k, tore, gegen, tage ] = s.s.slice( 4 * i, 4 * i + 4 ); return { k, tore, gegen, tage, art: Math.sign( tore - gegen ) + 1 }; } );
		let summe = 0;
		s.r = s.spiele.map( ( x ) => summe += [ 0, 1, 3 ][ x.art ] );
		return [ s.j, s ];
	} ) );
	let [ ja, jb, n ] = d.start, merker = 0, nahZu = ja;

	const A = () => alle.get( ja ), B = () => alle.get( jb ), bis = () => Math.min( A().r.length, B().r.length );
	const wort = ( x ) => d.woerter[ x ] ?? String( x );
	const nach = ( x ) => x === 1 ? 'Nach dem ersten Spiel' : `Nach ${ x } Spielen`;
	const liste = ( t ) => t.length > 1 ? `${ t.slice( 0, -1 ).join( ', ' ) } und ${ t.at( -1 ) }` : t[ 0 ];
	const el = ( name, text = '', klasse = '' ) => { const e = document.createElement( name ); e.textContent = text; if ( klasse ) e.className = klasse; return e; };

	/* Dieselben Sätze schreibt inc/zwilling.php. */
	const titel = () => {
		const weit = A().r[ n - 1 ] - B().r[ n - 1 ], x = Math.abs( weit );
		return weit ? `${ nach( n ) } lag ${ ( weit > 0 ? A() : B() ).t } um ${ x === 1 ? 'einen Punkt' : `${ wort( x ) } Punkte` } vorn` : `${ nach( n ) } stand es gleich`;
	};
	const ende = ( z ) => z.e ? z.e + ( z.e.includes( ' und ' ) ? `, ${ z.r.at( -1 ) }\u00a0Punkte` : ` mit ${ z.r.at( -1 ) }\u00a0Punkten` ) + ( z.r.length > 34 ? ` aus ${ z.r.length } Spielen` : '' ) : 'läuft noch';
	const abstand = ( a, b ) => { const x = Math.min( a.r.length, b.r.length ); let s = 0; for ( let i = 0; i < x; i++ ) s += Math.abs( a.r[ i ] - b.r[ i ] ); return s / x; };
	const nah = ( a ) => [ ...alle.values() ].reverse().filter( ( z ) => z !== a && z.o && z.l === a.l ).map( ( z ) => [ z, abstand( a, z ) ] ).sort( ( x, y ) => Math.round( ( x[ 1 ] - y[ 1 ] ) * 1e6 ) ).slice( 0, 5 );
	const fazit = ( a, wie ) => {
		let satz = '';
		if ( a.l === 1 ) {
			[ [ 'Meister wurde Gladbach', ( z ) => z.o === 1 ], [ 'Abgestiegen ist Gladbach', ( z ) => z.ab ] ].forEach( ( [ was, gilt ] ) => {
				const da = wie.filter( gilt ).map( ( z ) => z.t );
				if ( da.length ) satz += `${ was } in ${ da.length === wie.length ? `allen ${ wort( wie.length ) }` : `${ da.length === 1 ? 'einer' : wort( da.length ) } davon: ${ liste( da ) }` }. `;
			} );
			satz ||= 'Meister wurde Gladbach in keiner davon, abgestiegen ist es auch nie. ';
		}
		const x = a.r.length;
		if ( ! a.o && wie.length && wie.every( ( z ) => z.r[ x - 1 ] > a.r[ x - 1 ] ) ) satz += `Mehr Punkte als jetzt hatte Gladbach nach ${ x } Spielen aber in jeder von ihnen.`;
		return satz.trim();
	};
	const zahlen = ( z ) => {
		const aus = { punkte: 0, s: 0, u: 0, n: 0, tore: 0, gegen: 0, heim: 0, weg: 0 };
		z.spiele.slice( 0, n ).forEach( ( x ) => { const p = [ 0, 1, 3 ][ x.art ]; aus.punkte += p; aus.tore += x.tore; aus.gegen += x.gegen; aus[ ART[ x.art ] ]++; aus[ x.k % 2 ? 'heim' : 'weg' ] += p; } );
		return aus;
	};
	const spiel = ( z ) => {
		const x = z.spiele[ n - 1 ], v = d.vereine[ x.k >> 1 ], heim = x.k % 2, t = new Date( ( z.los + x.tage * 86400 ) * 1000 );
		return { text: `${ x.tore }:${ x.gegen } ${ v[ heim ? 0 : 1 ] }`, tag: ` am ${ t.getUTCDate() }.\u00a0${ MONATE[ t.getUTCMonth() ] } ${ t.getUTCFullYear() }`, url: z.u && v[ 2 ] ? `${ d.adresse }${ z.t.replace( '/', '-' ) }/${ heim ? `gladbach-${ v[ 2 ] }` : `${ v[ 2 ] }-gladbach` }/` : '' };
	};

	const hochZu = ( a, b ) => Math.max( 40, Math.ceil( Math.max( a.r.at( -1 ), b.r.at( -1 ) ) / 20 ) * 20 );
	const treppe = ( r, hoch ) => `M0 ${ hoch }${ r.map( ( p, i ) => `V${ hoch - p }H${ i + 1 }` ).join( '' ) }`;
	const svg = ( a, b ) => { const hoch = hochZu( a, b ); return [ `0 0 ${ Math.max( a.r.length, b.r.length ) } ${ hoch }`, `<path class="ist-b" d="${ treppe( b.r, hoch ) }"/><path class="ist-a" d="${ treppe( a.r, hoch ) }"/>` ]; };
	const male = ( bild, a, b ) => { const [ box, wege ] = svg( a, b ); bild.setAttribute( 'viewBox', box ); bild.innerHTML = wege; };
	const lage = ( a, b ) => {
		const hoch = hochZu( a, b ), y = [ a, b ].map( ( z ) => z.r.at( -1 ) / hoch * 100 ), eng = 11 - Math.abs( y[ 0 ] - y[ 1 ] );
		if ( eng > 0 && Math.abs( a.r.length - b.r.length ) < 6 ) { const hin = y[ 0 ] >= y[ 1 ] ? 1 : -1; y[ 0 ] += hin * eng / 2; y[ 1 ] -= hin * eng / 2; }
		return y;
	};

	/* Was sich mit den Spielzeiten ändert. */
	const paar = () => {
		const a = A(), b = B(), lang = Math.max( a.r.length, b.r.length ), hoch = hochZu( a, b ), y = lage( a, b );
		feld.style.setProperty( '--n', lang );
		feld.style.setProperty( '--m', bis() );
		male( $( '.zwilling__feld svg' ), a, b );
		$( '.zwilling__hilfe' ).replaceChildren( ...Array.from( { length: hoch / 20 }, ( _, i ) => { const s = el( 'span', ( i + 1 ) * 20 ); s.style.bottom = `${ ( i + 1 ) * 2000 / hoch }%`; return s; } ) );
		[ a, b ].forEach( ( z, i ) => {
			const k = 'ab'[ i ], schluss = $( `.zwilling__feld .ist-${ k }.zwilling__ende` ), reihe = $$( '.zwilling__streifen' )[ i ];
			schluss.textContent = z.r.at( -1 );
			schluss.style.setProperty( '--w', z.r.length );
			schluss.style.bottom = `${ y[ i ] }%`;
			reihe.style.setProperty( '--n', lang );
			reihe.replaceChildren( ...z.spiele.map( ( x ) => el( 'i', '', `ist-${ ART[ x.art ] }` ) ) );
			$( `#z-${ k }` ).value = z.j;
			$$( `[data-t="${ k }"]` ).forEach( ( e ) => { e.textContent = z.t; } );
			$$( '[data-dazu]' ).forEach( ( e ) => { e.querySelectorAll( 'td' )[ i ].textContent = e.dataset.dazu === 'ende' ? ende( z ) : z.x[ e.dataset.dazu ] || '–'; } );
			const weg = $( `[data-zeit="${ k }"]` );
			weg.textContent = `Zur Saison ${ z.t }`;
			weg.href = z.o ? d.zeiten.replace( '%', z.t.replace( '/', '-' ) ) : d.adresse;
		} );
		regler.max = bis();
		if ( nahZu !== ja ) aehnliche();
		$$( '.zwilling__nah [data-zeig]' ).forEach( ( k ) => k.setAttribute( 'aria-pressed', k.dataset.zeig === `${ ja } ${ jb }` ) );
	};
	const aehnliche = () => {
		const a = A(), wie = nah( a );
		nahZu = ja;
		$( '#w-nah' ).textContent = `Diese Saisons ähneln ${ a.t } am meisten`;
		$( '.zwilling__fazit' ).textContent = fazit( a, wie.map( ( [ z ] ) => z ) );
		$( '.zwilling__nah ol' ).replaceChildren( ...wie.map( ( [ z, weit ] ) => {
			const li = el( 'li' ), bild = document.createElementNS( 'http://www.w3.org/2000/svg', 'svg' ), p = el( 'p' ), k = el( 'button', 'Vergleichen', 'mit-js' );
			bild.setAttribute( 'preserveAspectRatio', 'none' );
			bild.setAttribute( 'aria-hidden', 'true' );
			male( bild, a, z );
			p.append( el( 'b', z.t ), ' ', el( 'span', ende( z ) ), ' ', el( 'small', `Im Schnitt ${ weit.toFixed( 1 ).replace( '.', ',' ) } Punkte auseinander` ) );
			k.type = 'button';
			k.dataset.zeig = `${ a.j } ${ z.j }`;
			k.append( el( 'span', ` mit ${ z.t }`, 'screen-reader-text' ) );
			li.append( bild, p, k );
			return li;
		} ) );
	};
	/* Was sich mit jedem Spiel ändert. */
	const stand = () => {
		const a = A(), b = B(), t = titel(), zahl = [ zahlen( a ), zahlen( b ) ];
		const voll = { punkte: 1, s: 1, tore: 1 };
		zahl.forEach( ( z ) => { voll.punkte = Math.max( voll.punkte, z.punkte ); voll.s = Math.max( voll.s, z.s, z.u, z.n ); voll.tore = Math.max( voll.tore, z.tore, z.gegen ); } );
		feld.style.setProperty( '--x', n );
		[ a, b ].forEach( ( z, i ) => {
			const teil = $( `.zwilling__seite.ist-${ 'ab'[ i ] }` ), s = spiel( z ), link = el( s.url ? 'a' : 'span', s.text );
			teil.querySelector( '[data-punkte]' ).textContent = z.r[ n - 1 ];
			teil.querySelector( '[data-platz]' ).textContent = `Platz\u00a0${ z.p[ n - 1 ] }${ z.l === 2 ? ', 2. Liga' : '' }`;
			if ( s.url ) link.href = s.url;
			$( `.zwilling__spiele .ist-${ 'ab'[ i ] }` ).replaceChildren( link, s.tag );
			Object.entries( d.zeilen ).forEach( ( [ k, [ , mass ] ] ) => {
				const td = $( `[data-zeile="${ k }"]` ).querySelectorAll( 'td' )[ i ];
				td.style.setProperty( '--v', zahl[ i ][ k ] / voll[ mass ] );
				td.firstElementChild.textContent = zahl[ i ][ k ];
			} );
		} );
		$( '#w-vorn' ).textContent = t;
		$( '#w-zahlen' ).textContent = nach( n );
		regler.value = n;
		regler.setAttribute( 'aria-valuetext', `${ t }, ${ a.r[ n - 1 ] } zu ${ b.r[ n - 1 ] } Punkte` );
		$( '[data-schritt="-1"]' ).setAttribute( 'aria-disabled', n === 1 );
		$( '[data-schritt="1"]' ).setAttribute( 'aria-disabled', n === bis() );
	};

	const raute = () => `#${ ja }-${ jb }-${ n }`, link = () => location.origin + location.pathname + location.search + raute();
	/* Erst merken und ansagen, wenn Ruhe ist: Safari lässt nur 100 Adresswechsel in 30 Sekunden zu. */
	const merken = ( sagen ) => {
		clearTimeout( merker );
		status.textContent = '';
		merker = setTimeout( () => { history.replaceState( { eigen: 1 }, '', raute() ); if ( sagen ) status.replaceChildren( el( 'span', `${ titel() }, ${ A().r[ n - 1 ] } zu ${ B().r[ n - 1 ] } Punkte.`, 'screen-reader-text' ) ); }, 350 );
	};
	const waehle = ( a, b, x ) => { ja = a; jb = b; n = Math.max( 1, Math.min( bis(), x ) ); paar(); stand(); };
	const geh = ( x, sagen ) => { const neu = Math.max( 1, Math.min( bis(), x ) ); if ( neu !== n ) { n = neu; stand(); } merken( sagen ); };

	$$( 'select' ).forEach( ( s, i ) => {
		s.disabled = false;
		// Wer rechts und links dieselbe Saison wählt, tauscht die beiden. Stand der Regler am Ende, bleibt er am Ende.
		s.addEventListener( 'change', () => {
			const neu = +s.value, paarNeu = i ? [ neu === ja ? jb : ja, neu ] : [ neu, neu === jb ? ja : jb ], amEnde = n === bis();
			waehle( ...paarNeu, amEnde ? 99 : n );
			merken( true );
		} );
	} );
	regler.addEventListener( 'input', () => geh( +regler.value ) );
	const flaeche = $( '.zwilling__flaeche' ), hierher = ( e ) => { const r = flaeche.getBoundingClientRect(); geh( Math.floor( ( e.clientX - r.left ) / r.width * Math.max( A().r.length, B().r.length ) ) + 1 ); };
	let davor = n;
	flaeche.addEventListener( 'pointerdown', ( e ) => { if ( e.button ) return; davor = n; flaeche.setPointerCapture?.( e.pointerId ); hierher( e ); } );
	// Übernimmt der Browser den Finger zum Scrollen, gilt wieder das alte Spiel.
	flaeche.addEventListener( 'pointercancel', () => geh( davor ) );
	flaeche.addEventListener( 'pointermove', ( e ) => { if ( flaeche.hasPointerCapture?.( e.pointerId ) ) hierher( e ); } );
	seite.addEventListener( 'click', ( e ) => {
		const k = e.target.closest( 'button' );
		if ( ! k ) return;
		if ( k.dataset.schritt ) geh( n + +k.dataset.schritt, true );
		else if ( k.dataset.zeig ) {
			const [ a, b, x ] = k.dataset.zeig.split( ' ' ).map( Number );
			waehle( a, b, x || 99 );
			merken( true );
			$( '.zwilling__buehne' ).scrollIntoView( { behavior: ruhig.matches ? 'auto' : 'smooth', block: 'start' } );
			regler.focus( { preventScroll: true } );
		}
		else if ( 'link' in k.dataset ) ( navigator.clipboard?.writeText( link() ) ?? Promise.reject() ).then( () => { status.textContent = 'Der Link ist kopiert.'; }, () => { status.textContent = link(); } );
		else if ( 'bild' in k.dataset ) teile();
	} );

	/* Das Bild zum Teilen: beide Treppen, groß. */
	const teile = async () => {
		const a = A(), b = B(), lang = Math.max( a.r.length, b.r.length ), hoch = hochZu( a, b );
		const ging = await window.dctBild?.( {
			ueber: `${ a.t } gegen ${ b.t }`, zahl: `${ a.r[ n - 1 ] } : ${ b.r[ n - 1 ] }`, satz: titel(), text: `${ titel() }. ${ a.t }: ${ ende( a ) }. ${ b.t }: ${ ende( b ) }.`, url: link(), datei: `gladbach-${ ja }-${ jb }-nach-${ n }`, farbe: '#fff', gruen: [ a.t, String( a.r[ n - 1 ] ) ], grafikHoehe: 560,
			alt: `Gladbachs Punkte nach jedem Spiel, ${ a.t } in Grün und ${ b.t } in Weiß`,
			grafik: ( c, br, h, f ) => {
				const x = ( i ) => i / lang * ( br - 90 ), y = ( p ) => h - 10 - p / hoch * ( h - 50 );
				c.fillStyle = '#ffffff24';
				c.fillRect( x( n - 1 ), 0, x( 1 ), h );
				[ [ b, '#fff', 7 ], [ a, f.GRUEN, 11 ] ].forEach( ( [ z, farbe, dick ] ) => {
					c.strokeStyle = farbe; c.lineWidth = dick; c.lineJoin = 'miter';
					c.beginPath(); c.moveTo( 0, y( 0 ) );
					z.r.forEach( ( p, i ) => { c.lineTo( x( i ), y( p ) ); c.lineTo( x( i + 1 ), y( p ) ); } );
					c.stroke();
				} );
				const oben = lage( a, b );
				c.textBaseline = 'middle'; c.textAlign = 'left'; c.font = '900 52px Sofia';
				[ a, b ].forEach( ( z, i ) => { c.fillStyle = i ? '#fff' : f.GRUEN; c.fillText( z.r.at( -1 ), x( z.r.length ) + 14, y( oben[ i ] / 100 * hoch ) ); } );
			},
		} );
		if ( ! ging ) status.textContent = 'Das Bild ließ sich in deinem Browser nicht erstellen. Der Link funktioniert.';
	};

	/* „#2010-1998-17“ */
	const lesen = () => {
		const [ , a, b, x ] = location.hash.match( /^#(\d{4})-(\d{4})(?:-(\d{1,2}))?$/ ) ?? [];
		if ( ! alle.has( +a ) || ! alle.has( +b ) || a === b ) return false;
		waehle( +a, +b, +( x ?? 99 ) );
		return true;
	};
	if ( ! lesen() ) waehle( ja, jb, n );
	addEventListener( 'hashchange', lesen );
	seite.classList.add( 'ist-bereit' );
} )();
