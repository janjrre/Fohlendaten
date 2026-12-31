/* Spielarchiv: Ergebnis antippen, nach Gegner, Zeit und Ort filtern. Die Auswahl steht hinter dem # und lässt sich teilen. */
( () => {
	const main = document.querySelector( '.archiv' ), extra = JSON.parse( document.getElementById( 'a-extra' )?.textContent || 'null' );
	if ( ! main || ! extra ) return;
	const $ = ( s ) => main.querySelector( s ), gegner = $( '#a-gegner' ), zeit = $( '#a-zeit' ), orte = [ ...main.querySelectorAll( '[name="a-ort"]' ) ], zellen = [ ...main.querySelectorAll( '.ergebnisse button' ) ];
	const liste = $( '.archiv__liste ol' ), titel = $( '.archiv__titel' ), summe = $( '[data-summe]' ), kopf = $( '.archiv__liste h2' ), mehr = $( '.archiv__mehr .knopf' ), leeren = main.querySelectorAll( '[data-leer]' ), alsBild = $( '[data-bild]' );
	const MONATE = 'Januar Februar März April Mai Juni Juli August September Oktober November Dezember'.split( ' ' ), SCHRITT = 20;
	const WORT = 'null ein zwei drei vier fünf sechs sieben acht neun zehn elf zwölf'.split( ' ' );
	const zahl = ( n ) => n.toLocaleString( 'de-DE' ), menge = ( n, eins, viele ) => `${ zahl( n ) } ${ n === 1 ? eins : viele }`, den = ( n ) => ( { HSV: 'den HSV', 'Stuttgarter Kickers': 'die Stuttgarter Kickers', 'VfB Leipzig': 'den VfB Leipzig' }[ n ] ?? n );
	const ruhig = matchMedia( '(prefers-reduced-motion:reduce)' ).matches, el = ( n, t ) => { const e = document.createElement( n ); if ( t ) e.textContent = t; return e; };
	let spiele = null, laden = null, wahl = '', genau = '', offen = SCHRITT, treffer = [];

	// Zeile: [ Datum (minus = unsicher), heim, Gegner, Tore, Gegentore, Torschützen ]
	const hole = () => laden ||= fetch( main.dataset.daten ).then( ( r ) => { if ( ! r.ok ) throw 0; return r.json(); } ).then( ( d ) => { spiele = d.spiele.map( ( s ) => [ s[ 0 ], s[ 1 ], d.gegner[ s[ 2 ] ], s[ 3 ], s[ 4 ], s[ 5 ] ] ).concat( extra.laufend ).sort( ( a, b ) => Math.abs( b[ 0 ] ) - Math.abs( a[ 0 ] ) ); } ).catch( ( e ) => { laden = null; throw e; } );
	const tore = ( t ) => t.split( '; ' ).map( ( x ) => x.replace( /^(\D+?) (\d.*)$/, ( _, n, m ) => `${ n } (${ m.replace( /\d+(\+\d+)?/g, ( z, plus ) => plus ? z.replace( '+', '.+' ) : z > 90 ? `90.+${ z - 90 }` : `${ z }.` ).replace( / E\b/g, ' per Elfmeter' ) })` ) ).join( ', ' );
	const feld = ( s ) => `${ Math.min( 8, s[ 3 ] ) }:${ Math.min( 7, s[ 4 ] ) }`, ort = () => orte.find( ( o ) => o.checked ).value;
	// Jedes Spiel hat einen Spielzettel: /saison/2019-20/gladbach-bayern/
	const zettel = ( s ) => {
		const n = Math.abs( s[ 0 ] ), j = Math.floor( n / 10000 ) - ( n % 10000 < 701 ? 1 : 0 );
		if ( ! extra.zettel ) return '';
		const g = s[ 2 ].replace( 'Union Berlin', 'Union' ).toLowerCase().replace( /[äöüß]/g, ( z ) => ( { ä: 'ae', ö: 'oe', ü: 'ue', ß: 'ss' }[ z ] ) ).normalize( 'NFD' ).replace( /[\u0300-\u036f]/g, '' ).replace( /[^a-z0-9]+/g, '-' );
		return `${ extra.zettel }${ j }-${ String( ( j + 1 ) % 100 ).padStart( 2, '0' ) }/${ s[ 1 ] ? `gladbach-${ g }` : `${ g }-gladbach` }/`;
	};
	const zeile = ( s ) => {
		const n = Math.abs( s[ 0 ] ), li = el( 'li' ), p = el( 'p' ), wer = el( zettel( s ) ? 'a' : 'span', `${ s[ 1 ] ? 'zu Hause' : 'auswärts' } gegen ${ den( s[ 2 ] ) }` ), story = extra.storys[ n ];
		if ( zettel( s ) ) wer.href = zettel( s );
		li.className = 'ist-' + ( s[ 3 ] > s[ 4 ] ? 's' : s[ 3 ] === s[ 4 ] ? 'u' : 'n' );
		p.append( wer, el( 'small', `${ s[ 0 ] > 0 ? `${ n % 100 }. ` : '' }${ MONATE[ Math.floor( n / 100 ) % 100 - 1 ] } ${ Math.floor( n / 10000 ) }${ s[ 5 ] ? `, ${ tore( s[ 5 ] ) }` : '' }` ) );
		if ( story ) { const a = el( 'a', story[ 0 ] ); a.href = story[ 1 ]; a.className = 'pfeil'; p.append( a ); }
		li.append( el( 'b', `${ s[ 3 ] }:${ s[ 4 ] }` ), p );
		return li;
	};
	const name = ( e ) => { const [ t, g ] = e.split( ':' ); return ( t === '8' ? 'Acht und mehr' : t ) + ( t === '8' || g === '7' ? ' zu ' : ':' ) + ( g === '7' ? 'sieben und mehr' : g ); };
	const zeige = () => {
		liste.replaceChildren( ...treffer.slice( 0, offen ).map( zeile ) );
		mehr.hidden = treffer.length <= offen;
	};
	const rechne = () => {
		const g = gegner.value, z = +zeit.value, o = ort();
		const auswahl = spiele.filter( ( s ) => ( ! g || s[ 2 ] === g || ( g === 'Duisburg' && s[ 2 ] === 'Meiderich' ) ) && ( ! o || ( o === 'h' ) === !! s[ 1 ] ) && ( ! z || Math.floor( Math.abs( s[ 0 ] ) / 100000 ) * 10 === z ) );
		const je = {}, b = [ 0, 0, 0, 0, 0 ];
		auswahl.forEach( ( s ) => { je[ feld( s ) ] = ( je[ feld( s ) ] || 0 ) + 1; b[ s[ 3 ] > s[ 4 ] ? 0 : s[ 3 ] === s[ 4 ] ? 1 : 2 ]++; b[ 3 ] += s[ 3 ]; b[ 4 ] += s[ 4 ]; } );
		// „12:0“ steht in der Tafel im Feld „acht und mehr“, gemeint ist trotzdem nur dieses Ergebnis.
		if ( genau && ! auswahl.some( ( s ) => `${ s[ 3 ] }:${ s[ 4 ] }` === genau ) ) genau = wahl = '';
		if ( wahl && ! je[ wahl ] ) wahl = '';
		const hoch = Math.max( 6, ...Object.values( je ) );
		zellen.forEach( ( k ) => {
			const n = je[ k.dataset.e ] || 0;
			k.textContent = n || '';
			k.disabled = ! n;
			k.className = k.className.replace( /\bw\d/, `w${ n ? Math.max( 1, Math.ceil( Math.sqrt( n / hoch ) * 5 ) ) : 0 }` );
			k.setAttribute( 'aria-pressed', String( k.dataset.e === wahl ) );
			k.setAttribute( 'aria-label', `${ name( k.dataset.e ).replace( ':', ' zu ' ) }, ${ menge( n, 'Spiel', 'Spiele' ) }` );
		} );
		main.querySelector( '.ergebnisse' ).classList.toggle( 'hat-wahl', !! wahl );
		titel.textContent = auswahl.length ? `${ menge( auswahl.length, 'Spiel', 'Spiele' ) }${ g ? ` gegen ${ den( g ) }` : '' }, ${ menge( b[ 0 ], 'Sieg', 'Siege' ) }` : `Kein Spiel${ g ? ` gegen ${ den( g ) }` : '' } in dieser Zeit`;
		// Ohne Treffer hilft es zu wissen, wann es das Duell überhaupt gab.
		const duell = auswahl.length || ! g ? [] : spiele.filter( ( s ) => s[ 2 ] === g ), wann = ( s ) => { const n = Math.abs( s[ 0 ] ); return `${ s[ 0 ] > 0 ? `am ${ n % 100 }.\u00a0` : 'im ' }${ MONATE[ Math.floor( n / 100 ) % 100 - 1 ] } ${ Math.floor( n / 10000 ) }`; };
		main.classList.toggle( 'ist-leer', ! auswahl.length );
		summe.textContent = ! auswahl.length ? ( duell.length > 1 ? `Das erste Ligaspiel gegen ${ den( g ) } war ${ wann( duell.at( -1 ) ) }, das bisher letzte ${ wann( duell[ 0 ] ) }.` : '' ) : `${ zahl( b[ 1 ] ) } Remis, ${ menge( b[ 2 ], 'Niederlage', 'Niederlagen' ) }, ${ zahl( b[ 3 ] ) }:${ zahl( b[ 4 ] ) } Tore`;
		treffer = genau ? auswahl.filter( ( s ) => `${ s[ 3 ] }:${ s[ 4 ] }` === genau ) : wahl ? auswahl.filter( ( s ) => feld( s ) === wahl ) : auswahl;
		kopf.textContent = wahl ? `${ genau || name( wahl ) } gab es ${ WORT[ treffer.length ] ? WORT[ treffer.length ] + 'mal' : zahl( treffer.length ) + '-\u2060mal' }` : g || z || o ? 'Die Spiele dazu' : 'Die letzten Spiele';
		leeren.forEach( ( k ) => { k.hidden = ! ( g || z || o || wahl ); } );
		alsBild.hidden = ! wahl || ! window.dctBild;
		offen = wahl || g || z || o ? SCHRITT : 8;
		zeige();
		const h = new URLSearchParams( Object.entries( { gegner: g, zeit: zeit.value, ort: o, ergebnis: ( genau || wahl ).replace( ':', '-' ) } ).filter( ( x ) => x[ 1 ] ) ).toString();
		history.replaceState( null, '', h ? '#' + h : location.pathname + location.search );
	};
	const los = ( danach ) => hole().then( () => { rechne(); danach?.(); }, () => { titel.textContent = 'Die Spiele ließen sich gerade nicht laden'; } );
	const hin = ( e ) => { const r = e.getBoundingClientRect(); if ( r.top < 60 || r.top > innerHeight * .8 ) e.scrollIntoView( { block: 'start', behavior: ruhig ? 'auto' : 'smooth' } ); };

	[ gegner, zeit, ...orte ].forEach( ( e ) => e.addEventListener( 'change', () => los() ) );
	zellen.forEach( ( k ) => k.addEventListener( 'click', () => { wahl = wahl === k.dataset.e && ! genau ? '' : k.dataset.e; genau = ''; los( () => wahl && hin( kopf ) ); } ) );
	mehr.addEventListener( 'click', () => { const n = offen; offen += SCHRITT; zeige(); const l = liste.children[ n ]; if ( l ) { l.tabIndex = -1; l.focus( { preventScroll: true } ); } } );
	const leer = () => { gegner.value = zeit.value = ''; orte[ 0 ].checked = true; wahl = genau = ''; };
	leeren.forEach( ( k ) => k.addEventListener( 'click', () => { leer(); los( () => { if ( k.form ) { gegner.focus( { preventScroll: true } ); return; } titel.focus( { preventScroll: true } ); titel.scrollIntoView( { block: 'center', behavior: ruhig ? 'auto' : 'smooth' } ); } ); } ) );
	main.querySelectorAll( '[data-gegner]' ).forEach( ( k ) => k.addEventListener( 'click', () => { leer(); gegner.value = k.dataset.gegner; los( () => { $( '.archiv__suche' ).scrollIntoView( { block: 'start', behavior: ruhig ? 'auto' : 'smooth' } ); gegner.focus( { preventScroll: true } ); } ); } ) );
	alsBild.addEventListener( 'click', () => {
		const g = gegner.value, z = zeit.value, wo = [ g ? `gegen ${ den( g ) }` : '', { h: 'zu Hause', a: 'auswärts' }[ ort() ], z ? `in den ${ z.slice( 2 ) === '00' ? '2000ern' : z.slice( 2 ) + 'ern' }` : 'seit 1965' ].filter( Boolean ).join( ' ' );
		const rand = ! genau && /^8|7$/.test( wahl ), l = rand ? [ ...treffer ].sort( ( x, y ) => Math.abs( y[ 3 ] - y[ 4 ] ) - Math.abs( x[ 3 ] - x[ 4 ] ) )[ 0 ] : treffer[ 0 ], n = Math.abs( l[ 0 ] ), tag = `${ l[ 0 ] > 0 ? `${ n % 100 }. ` : '' }${ MONATE[ Math.floor( n / 100 ) % 100 - 1 ] } ${ Math.floor( n / 10000 ) }`;
		const satz = rand ? `${ l[ 0 ] > 0 ? 'Am' : 'Im' } ${ tag }${ g ? '' : ` gegen ${ den( l[ 2 ] ) }` }. ${ kopf.textContent }` : `${ kopf.textContent.replace( /^.* gab es/, 'Gab es' ) }, ${ treffer.length > 1 ? 'zuletzt ' : '' }am ${ tag }${ g ? '' : ` gegen ${ den( l[ 2 ] ) }` }`.replace( / am (?=[A-Z])/, ' im ' );
		const stufen = zellen.map( ( k ) => [ ...k.dataset.e.split( ':' ).map( Number ), +( /\bw(\d)/.exec( k.className ) || [ 0, 0 ] )[ 1 ] ] );
		window.dctBild( {
			ueber: `Alle Ligaspiele Gladbachs ${ wo }`, zahl: `${ l[ 3 ] }:${ l[ 4 ] }`, farbe: l[ 3 ] > l[ 4 ] ? '' : l[ 3 ] < l[ 4 ] ? '#fff' : '#aab5ae', satz, text: `${ kopf.textContent } ${ wo }.`, url: location.href, datei: `gladbach-${ ( genau || wahl ).replace( ':', '-' ) }`, grafikHoehe: 400,
			grafik: ( c, b, h, f ) => {
				const w = h / 8, d = b / 9;
				stufen.forEach( ( [ t, e, s ] ) => {
					const ist = `${ t }:${ e }` === wahl;
					c.globalAlpha = ist ? 1 : s ? .25 + s * .14 : 1;
					c.fillStyle = ist ? f.WEISS : ! s ? '#16211d' : t > e ? f.GRUEN : t === e ? '#aab5ae' : '#5a6961';
					c.fillRect( t * d, e * w, d - 6, w - 6 );
				} );
				c.globalAlpha = 1;
			},
		} );
	} );
	const lies = () => {
		const h = new URLSearchParams( location.hash.slice( 1 ) );
		if ( ! [ 'gegner', 'zeit', 'ort', 'ergebnis' ].some( ( n ) => h.has( n ) ) ) return false;
		leer();
		gegner.value = h.get( 'gegner' ) || ''; if ( gegner.selectedIndex < 0 ) gegner.value = '';
		zeit.value = h.get( 'zeit' ) || ''; if ( zeit.selectedIndex < 0 ) zeit.value = '';
		( orte.find( ( o ) => o.value === h.get( 'ort' ) ) || orte[ 0 ] ).checked = true;
		const [ , t, g ] = /^(\d\d?)-(\d\d?)$/.exec( h.get( 'ergebnis' ) || '' ) || [];
		if ( t ) {
			wahl = feld( [ 0, 0, 0, +t, +g ] );
			if ( wahl !== `${ +t }:${ +g }` ) genau = `${ +t }:${ +g }`;
		}
		return true;
	};
	const nachAdresse = () => { if ( lies() ) los( () => wahl && hin( kopf ) ); };
	addEventListener( 'hashchange', nachAdresse );
	mehr.hidden = false;
	main.classList.add( 'ist-bereit' );
	nachAdresse();
	// Ohne Auswahl holt erst der erste Griff die Daten.
	mehr.addEventListener( 'click', ( e ) => { if ( ! spiele ) { e.stopImmediatePropagation(); los( () => { offen = SCHRITT; zeige(); } ); } }, { capture: true } );
} )();
