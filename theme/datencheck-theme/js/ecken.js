/* Seite „Über wie viele Ecken?“: zwei Gladbacher wählen, der kürzeste Weg über ihre Mitspieler erscheint. Rechnet genauso wie inc/ecken.php. Die Wahl steht nur in der Adresse, gespeichert wird nichts. */
( () => {
	const seite = document.querySelector( '[data-ecken]' );
	if ( ! seite ) return;
	const d = JSON.parse( seite.querySelector( 'script' ).textContent ), $ = ( s ) => seite.querySelector( s ), $$ = ( s ) => [ ...seite.querySelectorAll( s ) ], MEHR = 12;
	const ohne = ( t ) => t.normalize( 'NFD' ).replace( /[\u0300-\u036f]/g, '' ).replace( /ß/g, 'ss' ).replace( /ø/gi, 'o' ).replace( /ł/gi, 'l' ).replace( /đ/gi, 'd' ).toLowerCase();
	const ganz = ( url, vorn ) => url && ( /^https?:/.test( url ) ? url : vorn + url );
	const leute = d.leute.map( ( [ id, name, jahre, spiele, bild, url, stuecke, erster, offen ], rang ) => ( { rang, id, name, jahre, spiele, bild: ganz( bild, d.bilder ), url: ganz( url, d.seiten ), stuecke, erster, offen, suche: ohne( name ), h: stuecke.flatMap( ( [ a, b ] ) => Array.from( { length: b - a + 1 }, ( _, i ) => a + i ) ) } ) );
	const nach = new Map( leute.map( ( p ) => [ p.id, p ] ) );
	if ( d.start.some( ( id ) => ! nach.has( id ) ) ) return;

	/* Wer mit wem: je Mann die Mitspieler nach Rang, mit der Zahl der gemeinsamen Spielzeiten. h sind halbe Spielzeiten, gerade Zahlen die Hinrunde. */
	const kader = new Map();
	leute.forEach( ( p ) => p.h.forEach( ( h ) => kader.set( h, [ ...kader.get( h ) || [], p.rang ] ) ) );
	const netz = leute.map( ( p ) => {
		const mit = new Map();
		p.h.forEach( ( h ) => kader.get( h ).forEach( ( r ) => r !== p.rang && mit.set( r, ( mit.get( r ) || new Set() ).add( h >> 1 ) ) ) );
		return [ ...mit ].map( ( [ r, wann ] ) => [ r, wann.size ] ).sort( ( a, b ) => a[ 0 ] - b[ 0 ] );
	} );
	const weite = ( von ) => {
		const weit = new Map( [ [ von, 0 ] ] );
		for ( const [ r, n ] of weit ) netz[ r ].forEach( ( [ w ] ) => weit.has( w ) || weit.set( w, n + 1 ) );
		return weit;
	};
	/* schon: Männer, die auf diesem Weg gerade dran waren. Mit ihnen nimmt „Anderer Weg“ möglichst neue. */
	const suche = ( a, b, schon = new Set() ) => {
		if ( a > b ) { const r = suche( b, a, schon ); return { ...r, weg: [ ...r.weg ].reverse() }; }
		const weit = weite( a ), gut = new Map( [ [ a, 0 ] ] ), vor = new Map(), zahl = new Map( [ [ a, 1 ] ] );
		if ( ! weit.has( b ) ) return { weg: [], zahl: 0 };
		for ( const [ r, n ] of weit ) {
			if ( n >= weit.get( b ) ) break;
			netz[ r ].forEach( ( [ w, zusammen ] ) => {
				if ( weit.get( w ) !== n + 1 ) return;
				zahl.set( w, ( zahl.get( w ) || 0 ) + zahl.get( r ) );
				const wert = gut.get( r ) + 100 * Math.min( 3, zusammen ) + ( w === b ? 0 : Math.min( 300, leute[ w ].spiele ) - 2000 * schon.has( w ) );
				if ( wert > ( gut.get( w ) ?? -Infinity ) ) { gut.set( w, wert ); vor.set( w, r ); }
			} );
		}
		const weg = [ b ];
		while ( weg[ 0 ] !== a ) weg.unshift( vor.get( weg[ 0 ] ) );
		return { weg, zahl: zahl.get( b ) };
	};

	const paar = d.start.map( ( id ) => nach.get( id ).rang ), schon = new Set(), status = $( '[role="status"]' ), feld = $( '#e-suche' ), kasten = $( '.ecken__suchen' ), plan = $( '.ecken__plan' );
	let platz = -1, alle = false, weg = [], zahl = 0, selbst = false;

	const wort = ( n ) => [ 'null', 'eins', 'zwei', 'drei', 'vier', 'fünf', 'sechs', 'sieben', 'acht', 'neun', 'zehn', 'elf', 'zwölf' ][ n ] ?? String( n ), gross = ( t ) => t[ 0 ].toUpperCase() + t.slice( 1 );
	const tausend = ( n ) => String( n ).replace( /\B(?=(\d{3})+$)/g, '.' );
	const rund = ( x, n = 2 ) => String( +x.toFixed( n ) );
	const gesicht = ( p ) => p.bild ? `<img class="gesicht" src="${ p.bild }" width="160" height="160" alt="" loading="lazy" decoding="async">` : `<span class="gesicht gesicht--ohne" aria-hidden="true">${ p.erster.toUpperCase() }</span>`;
	const stuecke = ( j ) => j.reduce( ( a, x ) => { const l = a.at( -1 ); if ( l && l[ 1 ] === x - 1 ) l[ 1 ] = x; else a.push( [ x, x ] ); return a; }, [] );
	const beide = ( p, q ) => stuecke( p.h.filter( ( x ) => q.h.includes( x ) ) );
	const reihe = ( t ) => t.length > 1 ? `${ t.slice( 0, -1 ).join( ', ' ) } und ${ t.at( -1 ) }` : t[ 0 ];
	const zusammen = ( p, q ) => reihe( beide( p, q ).map( ( [ a, b ] ) => {
		const von = a + 1 >> 1, bis = b + 1 >> 1;
		if ( ! ( a % 2 ) && b === a + 1 ) return `${ von }/${ String( bis % 100 ).padStart( 2, '0' ) }`;
		return p.offen && q.offen && b === p.h.at( -1 ) ? `seit ${ von }` : von === bis ? String( von ) : `${ von } bis ${ bis }`;
	} ) );
	const ab = ( h ) => ( h + 1 ) / 2;
	const achsen = ( da ) => {
		const h = da.flatMap( ( p ) => p.h ), bis = ab( Math.max( ...h ) + 1 ), erst = ab( Math.min( ...h ) ), takt = bis - erst > 24 ? 10 : 5;
		return { von: Math.floor( erst / takt ) * takt, bis, takt };
	};
	const titel = () => weg.length ? [ 'Keine Ecke', 'Eine Ecke' ][ weg.length - 2 ] ?? `${ gross( wort( weg.length - 2 ) ) } Ecken` : 'Kein Weg';

	/* Dieselbe Treppe wie dct_ecken_kette() */
	const treppe = ( da ) => {
		const { von, bis, takt } = achsen( da ), b = bis - von, lage = ( [ x, y ] ) => `left:${ rund( ( ab( x ) - von ) / b * 100 ) }%;width:${ rund( ( y + 1 - x ) / 2 / b * 100 ) }%`, balken = ( s, art = '' ) => s.map( ( x ) => `<i${ art && ` class="${ art }"` } style="${ lage( x ) }"></i>` ).join( '' );
		let achse = '';
		for ( let j = von; j < bis - .06 * b; j += takt ) achse += `<i style="left:${ rund( ( j - von ) / b * 100 ) }%">${ j }</i>`;
		return `<div class="ecken__treppe${ b > 7 * takt ? ' ist-lang' : '' }" style="--takt:${ rund( takt / b * 100, 3 ) }%"><p class="ecken__achse" aria-hidden="true"><span>${ achse }</span></p><ol>${ da.map( ( p, i ) => {
			const q = da[ i + 1 ], s = q ? beide( p, q ) : [], st = q ? s : p.stuecke, links = ( ab( st[ 0 ][ 0 ] ) - von ) / b * 100, rechts = 100 - ( ab( st.at( -1 )[ 1 ] + 1 ) - von ) / b * 100, l = links > rechts, x = q ? 100 - ( l ? links : rechts ) : l ? rechts : links;
			return `<li class="${ l ? 'ist-links' : 'ist-rechts' }${ q ? '' : ' ist-ende' }${ q && x > 42 ? ' ist-eng' : '' }" style="--x:${ rund( x ) }%"><div class="ecken__bahn" aria-hidden="true">${ balken( p.stuecke ) }${ balken( s, 'ist-bruecke' ) }</div><div class="ecken__wer">${ gesicht( p ) }<div><h3><a href="${ p.url }">${ p.name }</a></h3><p>${ p.jahre }</p>${ q ? `<p class="ecken__mit"><span class="screen-reader-text">Mit ${ q.name } </span>zusammen ${ zusammen( p, q ).replace( / bis /g, '\u00a0bis\u00a0' ).replace( 'seit ', 'seit\u00a0' ) }</p>` : '' }</div></div></li>`;
		} ).join( '' ) }</ol></div>`;
	};

	/* Adresse: #guenter-netzer+marco-reus, bei einem anderen Weg mit allen dazwischen */
	const anker = () => {
		const [ a, b ] = paar, normal = suche( a, b ).weg;
		return ! selbst && a === nach.get( d.start[ 0 ] ).rang && b === nach.get( d.start[ 1 ] ).rang ? '' : `#${ ( weg.length && weg.join() !== normal.join() ? weg : paar ).map( ( r ) => leute[ r ].id ).join( '+' ) }`;
	};
	const merken = () => { selbst = true; history.replaceState( { eigen: 1 }, '', location.pathname + location.search + anker() ); };
	const adresse = () => ( document.querySelector( 'link[rel="canonical"]' )?.href || location.origin + location.pathname ) + anker();

	const zeichne = () => {
		const [ a, b ] = paar.map( ( r ) => leute[ r ] ), n = weg.length - 2;
		[ a, b ].forEach( ( p, i ) => {
			const k = $( `[data-wer="${ i }"]` );
			k.innerHTML = `${ gesicht( p ) }<span><small>${ i ? 'Zu' : 'Von' }</small><b>${ p.name }</b><small>${ p.jahre }</small></span>`;
			k.setAttribute( 'aria-expanded', i === platz );
		} );
		$$( '[data-paar]' ).forEach( ( k ) => k.setAttribute( 'aria-pressed', k.dataset.paar === `${ a.id }+${ b.id }` ) );
		$( '#e-zahl' ).textContent = titel();
		const allein = weg.length ? null : netz[ paar[ 0 ] ].length ? b : a;
		$( '.ecken__satz' ).textContent = allein ? `Von denen, die mit ${ allein.name } spielten, steht noch keiner in unserem Archiv.` : n ? `So weit ist es von ${ a.name } zu ${ b.name }. ${ zahl > 1 ? `${ zahl < 13 ? gross( wort( zahl ) ) : tausend( zahl ) } Wege sind gleich kurz, das ist einer davon.` : 'Ein anderer Weg ist nicht so kurz.' }` : `${ a.name } und ${ b.name } standen zusammen im Kader.`;
		plan.innerHTML = weg.length ? treppe( weg.map( ( r ) => leute[ r ] ) ) : '';
		$( '.ecken__legende' ).hidden = ! weg.length;
		$( '[data-anders]' ).hidden = zahl < 2;
		$( '[data-bild]' ).hidden = ! weg.length;
	};
	const neu = ( a, b ) => {
		paar[ 0 ] = a; paar[ 1 ] = b;
		schon.clear();
		( { weg, zahl } = suche( a, b ) );
	};

	/* Auswahl: erst die mit den meisten Spielen, mit Suche alle */
	const auswahl = () => {
		kasten.hidden = platz < 0;
		if ( platz < 0 ) return;
		const frage = ohne( feld.value.trim() ), anfang = ( p ) => p.suche.split( /[ -]/ ).some( ( w ) => w.startsWith( frage ) ) || p.suche.startsWith( frage );
		$( '#e-frage' ).textContent = platz ? 'Zu wem soll es gehen?' : 'Wer steht am Anfang?';
		const da = leute.filter( ( p ) => ! paar.includes( p.rang ) && p.suche.includes( frage ) );
		if ( frage ) da.sort( ( p, q ) => anfang( q ) - anfang( p ) || p.rang - q.rang );
		const viele = alle ? da : da.slice( 0, MEHR );
		$( '.ecken__leute' ).innerHTML = viele.map( ( p ) => `<li><button type="button" data-nimm="${ p.rang }">${ gesicht( p ) }<span>${ p.name }<small>${ p.jahre }</small></span></button></li>` ).join( '' ) || `<li class="ecken__keiner">${ paar.some( ( r ) => leute[ r ].suche.includes( frage ) ) ? 'Der ist schon ausgewählt.' : 'Keinen gefunden.' }</li>`;
		$( '[data-mehr]' ).hidden = viele.length === da.length;
		$( '[data-mehr]' ).textContent = `Alle ${ da.length } zeigen`;
	};
	const sanft = () => matchMedia( '(prefers-reduced-motion: reduce)' ).matches ? 'auto' : 'smooth';
	const zum = ( el, wohin = el ) => {
		el.focus( { preventScroll: true } );
		const r = wohin.getBoundingClientRect();
		if ( r.top < 0 || r.top > innerHeight - 260 ) wohin.scrollIntoView( { block: 'start', behavior: sanft() } );
	};
	const zu = () => { const i = platz; platz = -1; auswahl(); if ( i >= 0 ) { $( `[data-wer="${ i }"]` ).setAttribute( 'aria-expanded', 'false' ); zum( $( `[data-wer="${ i }"]` ) ); } };
	const zeig = () => { platz = -1; auswahl(); zeichne(); merken(); zum( $( '#e-zahl' ) ); };

	seite.addEventListener( 'click', ( e ) => {
		const k = e.target.closest( 'button' );
		if ( ! k ) return;
		status.textContent = '';
		if ( k.dataset.wer ) {
			if ( platz === +k.dataset.wer ) { zu(); return; }
			platz = +k.dataset.wer; feld.value = ''; alle = false;
			$$( '[data-wer]' ).forEach( ( x, i ) => x.setAttribute( 'aria-expanded', i === platz ) );
			auswahl(); zum( $( '#e-frage' ), kasten );
		} else if ( k.dataset.nimm ) { neu( ...platz ? [ paar[ 0 ], +k.dataset.nimm ] : [ +k.dataset.nimm, paar[ 1 ] ] ); zeig(); }
		else if ( k.dataset.paar ) { neu( ...k.dataset.paar.split( '+' ).map( ( id ) => nach.get( id ).rang ) ); zeig(); }
		else if ( 'zufall' in k.dataset ) {
			// Zwei mit mindestens 30 Spielen, die sich nicht direkt kennen: Sonst sagen die Namen niemandem etwas.
			const da = leute.filter( ( p ) => p.spiele > 29 ), zieh = () => da[ Math.floor( Math.random() * da.length ) ].rang;
			do neu( zieh(), zieh() ); while ( weg.length < 3 || paar[ 0 ] === paar[ 1 ] );
			zeig();
		} else if ( 'anders' in k.dataset ) {
			const alt = weg.join(), wie = ( liste ) => suche( ...paar, liste ).weg;
			weg.slice( 1, -1 ).forEach( ( r ) => schon.add( r ) );
			weg = wie( schon );
			// Alle Männer waren schon dran: von vorn, aber nicht gleich wieder derselbe Weg.
			if ( weg.join() === alt || weg.slice( 1, -1 ).every( ( r ) => schon.has( r ) ) ) { schon.clear(); alt.split( ',' ).slice( 1, -1 ).forEach( ( r ) => schon.add( +r ) ); weg = wie( new Set() ); if ( weg.join() === alt ) weg = wie( schon ); }
			zeichne(); merken();
			status.textContent = `Jetzt über ${ reihe( weg.slice( 1, -1 ).map( ( r ) => leute[ r ].name ) ) }.`;
		} else if ( 'mehr' in k.dataset ) { const n = $$( '[data-nimm]' ).length; alle = true; auswahl(); $$( '[data-nimm]' )[ n ]?.focus(); }
		else if ( 'doch' in k.dataset ) zu();
		else if ( 'link' in k.dataset ) { const url = adresse(); ( navigator.clipboard?.writeText( url ) ?? Promise.reject() ).then( () => { status.textContent = 'Der Link ist kopiert.'; }, () => { status.textContent = url; } ); }
		else if ( 'bild' in k.dataset ) bild();
	} );
	feld.addEventListener( 'input', () => { alle = false; auswahl(); } );
	// Enter in der Suche nimmt den Ersten, wenn etwas getippt ist.
	feld.addEventListener( 'keydown', ( e ) => { if ( e.key === 'Enter' && feld.value.trim() ) { e.preventDefault(); $( '[data-nimm]' )?.click(); } } );
	kasten.addEventListener( 'keydown', ( e ) => { if ( e.key === 'Escape' && ! ( e.target === feld && feld.value ) ) zu(); } );

	const bild = async () => {
		const da = weg.map( ( r ) => leute[ r ] ), n = da.length - 2, [ a, b ] = [ da[ 0 ], da.at( -1 ) ], hoch = Math.min( 640, 62 * da.length + 40 );
		const ging = await window.dctBild?.( {
			ueber: 'Über wie viele Ecken?', zahl: String( n ), satz: n ? `${ n === 1 ? 'Ecke' : 'Ecken' } von ${ a.name } zu ${ b.name }` : `Ecken: ${ a.name } und ${ b.name } standen zusammen im Kader`, text: n ? `Von ${ a.name } zu ${ b.name } sind es ${ n === 1 ? 'eine Ecke' : `${ wort( n ) } Ecken` }.` : `${ a.name } und ${ b.name } standen zusammen im Kader.`, url: adresse(), datei: 'ueber-ecken', grafikHoehe: hoch,
			alt: `Der Weg: ${ da.map( ( p ) => p.name ).join( ', ' ) }`,
			grafik: ( c, br, h, f ) => {
				const { von, bis, takt } = achsen( da ), x = ( j ) => ( j - von ) / ( bis - von ) * br, zeile = ( h - 40 ) / da.length, dick = Math.min( 22, zeile * .42 );
				c.font = '500 26px Instrument'; c.fillStyle = f.MATT; c.textBaseline = 'alphabetic';
				for ( let j = von; j < bis - .06 * ( bis - von ); j += takt ) { c.fillRect( x( j ), 0, 1.5, h - 36 ); c.fillText( j, x( j ), h - 4 ); }
				da.forEach( ( p, i ) => {
					const y = ( i + .5 ) * zeile, anfang = ab( p.h[ 0 ] ), schluss = ab( p.h.at( -1 ) + 1 ), mitte = x( ( anfang + schluss ) / 2 );
					if ( da[ i + 1 ] ) { c.fillStyle = f.WEISS; beide( p, da[ i + 1 ] ).forEach( ( [ s, e ] ) => c.fillRect( x( ab( s ) ), y, Math.max( 6, x( ab( e + 1 ) ) - x( ab( s ) ) ), zeile ) ); }
					c.fillStyle = f.GRUEN; p.stuecke.forEach( ( [ s, e ] ) => c.fillRect( x( ab( s ) ), y - dick / 2, Math.max( 6, x( ab( e + 1 ) ) - x( ab( s ) ) ), dick ) );
					c.font = `700 ${ Math.min( 34, zeile * .6 ) }px Instrument`; c.textBaseline = 'middle';
					const w = c.measureText( p.name ).width, rechts = mitte < br / 2, tx = rechts ? Math.min( x( schluss ) + 14, br - w ) : Math.max( 0, x( anfang ) - 14 - w );
					c.fillStyle = f.SCHWARZ; c.fillRect( tx - 6, y - zeile * .36, w + 12, zeile * .72 );
					c.fillStyle = f.WEISS; c.fillText( p.name, tx, y + 2 );
					c.textBaseline = 'alphabetic';
				} );
			},
		} );
		if ( ! ging ) status.textContent = 'Das Bild ließ sich in deinem Browser nicht erstellen. Der Link funktioniert.';
	};

	/* Mit einem Kürzel kommt man vom Steckbrief, mit zweien von einem Link, mit mehr von einem bestimmten Weg. */
	const lesen = () => {
		const ids = decodeURIComponent( location.hash.slice( 1 ) ).split( '+' ).filter( Boolean );
		if ( ! ids.length || ids.some( ( id ) => ! nach.has( id ) ) || new Set( ids ).size !== ids.length ) return false;
		const r = ids.map( ( id ) => nach.get( id ).rang );
		if ( r.length === 1 ) {
			// Der Partner ist einer der Großen, möglichst weit weg.
			const weit = weite( r[ 0 ] ), ziele = [ 'marco-reus', 'guenter-netzer', 'berti-vogts', 'uwe-kamps', 'lothar-matthaeus' ].map( ( id ) => nach.get( id )?.rang ).filter( ( x ) => x !== undefined && x !== r[ 0 ] );
			r.push( ziele.sort( ( a, b ) => ( weit.get( b ) || 0 ) - ( weit.get( a ) || 0 ) )[ 0 ] );
		}
		neu( r[ 0 ], r.at( -1 ) );
		if ( r.length > 2 && r.length === weg.length && r.every( ( x, i ) => ! i || netz[ x ].some( ( [ w ] ) => w === r[ i - 1 ] ) ) ) weg = r;
		selbst = true;
		return true;
	};
	( { weg, zahl } = suche( ...paar ) );
	if ( lesen() ) zeichne();
	addEventListener( 'hashchange', () => { if ( lesen() ) { platz = -1; auswahl(); zeichne(); } } );
	$( '[data-anders]' ).hidden = zahl < 2;
	seite.classList.add( 'ist-bereit' );
} )();
