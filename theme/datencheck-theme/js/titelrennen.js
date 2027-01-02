/* Seite „Titelrennen“: eine Saison wählen und Spieltag für Spieltag ablaufen lassen. Rechnet genauso wie inc/titelrennen.php. Die Wahl steht nur in der Adresse, gespeichert wird nichts. */
( () => {
	const seite = document.querySelector( '[data-rennen]' );
	if ( ! seite ) return;
	const d = JSON.parse( seite.querySelector( 'script' ).textContent ), $ = ( s ) => seite.querySelector( s ), $$ = ( s ) => [ ...seite.querySelectorAll( s ) ];
	const regler = $( 'input[type="range"]' ), drei = $( '[data-drei]' ), los = $( '[data-los]' ), tafel = $( '.rennen__tafel' ), status = $( '[role="status"]' ), ruhig = matchMedia( '(prefers-reduced-motion: reduce)' ), TAKT = 620;
	const MONATE = [ 'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember' ], AB = 'abcdefghijklmnopqr';
	let jahr = d.start, n = +regler.max, uhr = 0;

	const sieg = () => drei.checked ? 3 : 2, letzte = () => d.jahre[ jahr ].tage.length;
	const wort = ( z ) => [ 'null', 'ein', 'zwei', 'drei', 'vier', 'fünf', 'sechs', 'sieben', 'acht', 'neun', 'zehn', 'elf', 'zwölf' ][ z ] ?? String( z );
	const platz = ( p, von = 18 ) => p === von ? 'Letzter' : `${ [ 'Erst', 'Zweit', 'Dritt', 'Viert', 'Fünft', 'Sechst', 'Siebt', 'Acht', 'Neunt', 'Zehnt', 'Elft', 'Zwölft', 'Dreizehnt', 'Vierzehnt', 'Fünfzehnt', 'Sechzehnt', 'Siebzehnt' ][ p - 1 ] }er`;
	const zahl = ( z ) => `${ z > 0 ? '+' : z < 0 ? '\u2212' : '' }${ Math.abs( z ) }`;
	const name = ( j ) => `${ j }/${ String( ( +j + 1 ) % 100 ).padStart( 2, '0' ) }`;
	const tag = ( iso ) => { const [ j, m, t ] = iso.split( '-' ).map( Number ); return `${ t }. ${ MONATE[ m - 1 ] } ${ j }`; };
	const diff = ( t ) => t.tore - t.gegen;

	/* Die Tabellen nach jedem Spieltag, einmal gerechnet und dann behalten */
	const fertig = new Map();
	const tabellen = ( j, s ) => {
		const k = `${ j }-${ s }`;
		if ( ! fertig.has( k ) ) {
			const r = d.jahre[ j ], t = r.vereine.map( ( v ) => ( { name: v, sp: 0, tore: 0, gegen: 0, p: 0 } ) );
			fertig.set( k, r.spiele.map( ( schritt ) => {
				for ( let i = 0; i < schritt.length; i += 4 ) {
					const a = t[ AB.indexOf( schritt[ i ] ) ], b = t[ AB.indexOf( schritt[ i + 1 ] ) ], x = parseInt( schritt[ i + 2 ], 16 ), y = parseInt( schritt[ i + 3 ], 16 );
					[ [ a, x, y ], [ b, y, x ] ].forEach( ( [ v, tore, gegen ] ) => { v.sp++; v.tore += tore; v.gegen += gegen; v.p += tore > gegen ? s : +( tore === gegen ); } );
				}
				return t.map( ( v ) => ( { ...v } ) ).sort( ( v, w ) => w.p - v.p || diff( w ) - diff( v ) || w.tore - v.tore );
			} ) );
		}
		return fertig.get( k );
	};
	const lage = ( t ) => { const i = t.findIndex( ( v ) => v.name === 'Gladbach' ), wer = t[ i ? 0 : 1 ]; return { platz: i + 1, vor: t[ i ].p - wer.p, ich: t[ i ], wer }; };
	const verlauf = ( j, s ) => tabellen( j, s ).map( lage );
	const bahnen = ( t ) => {
		const oben = t.map( ( v, i ) => ( { ...v, platz: i + 1 } ) ), vorn = oben.slice( 0, d.zeigt );
		return vorn.some( ( v ) => v.name === 'Gladbach' ) ? vorn : [ ...vorn.slice( 0, -1 ), oben.find( ( v ) => v.name === 'Gladbach' ) ];
	};
	const weite = ( j, s ) => Math.max( 1, ...tabellen( j, s ).map( ( t ) => t[ 0 ].p - Math.min( ...bahnen( t ).map( ( v ) => v.p ) ) ) );
	const rahmen = ( s ) => { const alle = Object.keys( d.jahre ).flatMap( ( j ) => verlauf( j, s ).map( ( l ) => l.vor ) ); return [ Math.max( ...alle ), - Math.min( ...alle ) ]; };

	const dem = ( v ) => ( v === 'HSV' ? 'dem ' : '' ) + v;
	const abstand = ( l ) => l.vor ? `${ Math.abs( l.vor ) === 1 ? 'ein Punkt' : `${ wort( Math.abs( l.vor ) ) } Punkte` } ${ l.vor > 0 ? 'vor' : 'hinter' } ${ dem( l.wer.name ) }` : `punktgleich mit ${ dem( l.wer.name ) }`;
	const rang = ( l, ende ) => ende && l.platz === 1 ? 'Meister' : platz( l.platz ), titel = ( l, ende ) => `${ rang( l, ende ) }, ${ abstand( l ) }`;
	const dazu = ( l ) => {
		const mehr = l.wer.sp - l.ich.sp;
		return [ l.vor ? '' : `Tordifferenz ${ zahl( diff( l.ich ) ) } zu ${ zahl( diff( l.wer ) ) }.`, mehr ? `${ l.wer.name === 'HSV' ? 'Der HSV' : l.wer.name } hat ${ Math.abs( mehr ) === 1 ? 'ein Spiel' : `${ wort( Math.abs( mehr ) ) } Spiele` } ${ mehr > 0 ? 'mehr' : 'weniger' }.` : '' ].filter( Boolean ).join( ' ' );
	};
	const spiel = ( j, i ) => {
		const r = d.jahre[ j ], s = r.spiele[ i - 1 ].match( /.{4}/g ).find( ( x ) => x[ 0 ] === 'a' || x[ 1 ] === 'a' ), heim = s[ 0 ] === 'a', gegner = r.vereine[ AB.indexOf( s[ heim ? 1 : 0 ] ) ];
		return { heim, gegner, tag: r.tage[ i - 1 ], tore: parseInt( s[ heim ? 2 : 3 ], 16 ), gegen: parseInt( s[ heim ? 3 : 2 ], 16 ) };
	};
	const wie = ( s ) => `${ s.tore }:${ s.gegen } ${ s.heim ? `gegen ${ s.gegner === 'HSV' ? 'den ' : '' }${ s.gegner }` : s.gegner === 'HSV' ? 'beim HSV' : s.gegner === 'Schalke' ? 'auf Schalke' : `bei ${ s.gegner }` }`;
	const adresse = ( s ) => d.basis ? `${ d.basis }${ name( jahr ).replace( '/', '-' ) }/${ s.heim ? `gladbach-${ d.kurz[ s.gegner ] }` : `${ d.kurz[ s.gegner ] }-gladbach` }/` : '';

	/* Die Zeilen der Bahn. Wer den Platz wechselt, fährt von seiner alten Stelle an die neue. */
	const bahn = ( t, sanft ) => {
		const weit = weite( jahr, sieg() ), alt = new Map( $$( '.rennen__bahn li' ).map( ( li ) => [ li.querySelector( 'b' ).textContent, { y: li.offsetTop, r: +li.style.getPropertyValue( '--r' ) } ] ) );
		tafel.innerHTML = `<ol class="rennen__bahn" style="--weit:${ weit };--takt:${ weit > 12 ? 5 : 1 }">${ bahnen( t ).map( ( v ) => `<li${ v.name === 'Gladbach' ? ' class="ist-gladbach"' : '' } style="--r:${ +( ( t[ 0 ].p - v.p ) / weit ).toFixed( 4 ) }"><span class="rennen__platz">${ v.platz }</span><b>${ v.name }</b><span class="rennen__punkte">${ v.p }<span class="screen-reader-text"> ${ v.p === 1 ? 'Punkt' : 'Punkte' }</span></span><span class="rennen__spur" aria-hidden="true"><i${ t[ 0 ].p - v.p > weit / 2 ? ' class="ist-weit"' : '' }>${ t[ 0 ].p - v.p ? `<em>${ zahl( v.p - t[ 0 ].p ) }</em>` : '' }</i></span></li>` ).join( '' ) }</ol>`;
		if ( ! sanft || ruhig.matches || ! tafel.animate ) return;
		const art = { duration: TAKT * .72, easing: 'cubic-bezier(.3, .1, .2, 1)' };
		$$( '.rennen__bahn li' ).forEach( ( li ) => {
			const a = alt.get( li.querySelector( 'b' ).textContent ), lauf = li.querySelector( 'i' ), frei = lauf.parentNode.clientWidth - lauf.offsetWidth;
			if ( ! a ) { li.animate( [ { opacity: 0, transform: 'translateY(60%)' }, { opacity: 1, transform: 'none' } ], art ); return; }
			if ( a.y !== li.offsetTop ) li.animate( [ { transform: `translateY(${ a.y - li.offsetTop }px)` }, { transform: 'none' } ], art );
			const r = +li.style.getPropertyValue( '--r' );
			if ( a.r !== r ) lauf.animate( [ { transform: `translateX(${ ( r - a.r ) * frei }px)` }, { transform: 'none' } ], art );
		} );
	};
	const kurve = () => {
		const [ o, u ] = rahmen( sieg() );
		$( '.rennen__bild' ).innerHTML = `<div class="rennen__kurve" style="--o:${ o };--u:${ u }" aria-hidden="true">${ verlauf( jahr, sieg() ).map( ( l, i ) => `<i class="${ l.vor ? l.vor > 0 ? 'ist-vorn' : 'ist-hinten' : 'ist-gleich' }" style="--v:${ Math.abs( l.vor ) }" data-n="${ i + 1 }"></i>` ).join( '' ) }</div>`;
		const tage = d.jahre[ jahr ].tage, kurz = ( t ) => `${ +t.slice( 8 ) }. ${ MONATE[ +t.slice( 5, 7 ) - 1 ].replace( 'August', 'Aug.' ) }`;
		$( '.rennen__wo' ).innerHTML = `<p class="rennen__zeit" style="--neu:${ +( tage.filter( ( t ) => parseInt( t, 10 ) === jahr ).length / tage.length ).toFixed( 4 ) }" aria-hidden="true"><span>${ kurz( tage[ 0 ] ) }</span><span>${ jahr + 1 }</span><span>${ kurz( tage.at( -1 ) ) }</span></p>`;
	};
	const zeichne = ( sanft ) => {
		const t = tabellen( jahr, sieg() )[ n - 1 ], l = lage( t ), ende = n === letzte(), s = spiel( jahr, n ), url = adresse( s ), satz = titel( l, ende );
		$( '.rennen__wann b' ).textContent = name( jahr );
		$( '.rennen__wann span' ).textContent = n === 1 ? 'nach dem ersten Spiel' : `nach ${ n } Spielen`;
		$( '#r-stand' ).innerHTML = `${ rang( l, ende ) }<span class="screen-reader-text">,</span> <span class="rennen__um">${ abstand( l ) }</span>`;
		$( '.rennen__spiel' ).innerHTML = `${ tag( s.tag ) }: ${ url ? `<a href="${ url }">${ wie( s ) }</a>` : wie( s ) }`;
		$( '.rennen__dazu' ).textContent = dazu( l );
		bahn( t, sanft );
		$$( '.rennen__bild i' ).forEach( ( i, x ) => { i.classList.toggle( 'ist-da', x === n - 1 ); i.classList.toggle( 'ist-kommt', x >= n ); } );
		regler.value = n;
		regler.setAttribute( 'aria-valuetext', `${ n }. Spiel, ${ tag( s.tag ) }, ${ wie( s ) }: ${ satz }` );
	};

	const link = () => location.origin + location.pathname + location.search + raute();
	const raute = () => `#${ name( jahr ).replace( '/', '-' ) }${ n < letzte() ? `&spiel=${ n }` : '' }${ sieg() === 3 ? '&punkte=3' : '' }`;
	const merken = () => history.replaceState( { eigen: 1 }, '', raute() );
	const halt = () => { clearTimeout( uhr ); uhr = 0; los.textContent = n < letzte() && n > 1 ? 'Weiter laufen lassen' : 'Rennen starten'; };
	const weiter = () => {
		if ( n >= letzte() ) { halt(); merken(); status.textContent = `Die Saison ${ name( jahr ) } ist zu Ende: ${ titel( lage( tabellen( jahr, sieg() )[ n - 1 ] ), true ) }.`; return; }
		n++; zeichne( true );
		// Am Ende etwas länger stehen bleiben, damit man den letzten Spieltag mitbekommt.
		uhr = setTimeout( weiter, n > letzte() - 3 ? TAKT * 2 : TAKT );
	};
	const start = () => { status.textContent = ''; if ( n >= letzte() ) { n = 1; zeichne( true ); } los.textContent = 'Anhalten'; clearTimeout( uhr ); uhr = setTimeout( weiter, TAKT ); };
	const waehle = ( j ) => { clearTimeout( uhr ); jahr = j; n = letzte(); $$( '[data-jahr]' ).forEach( ( b ) => b.setAttribute( 'aria-pressed', +b.dataset.jahr === j ) ); kurve(); zeichne( false ); halt(); };

	seite.addEventListener( 'click', ( e ) => {
		const k = e.target.closest( 'button' ), saeule = e.target.closest( '[data-n]' );
		if ( saeule ) { n = +saeule.dataset.n; zeichne( true ); halt(); merken(); return; }
		if ( ! k ) return;
		status.textContent = '';
		if ( k.dataset.jahr ) { waehle( +k.dataset.jahr ); merken(); }
		else if ( k === los ) { if ( uhr ) { halt(); merken(); } else start(); }
		else if ( 'link' in k.dataset ) ( navigator.clipboard?.writeText( link() ) ?? Promise.reject() ).then( () => { status.textContent = 'Der Link ist kopiert.'; }, () => { status.textContent = link(); } );
		else if ( 'bild' in k.dataset ) bild();
	} );
	regler.addEventListener( 'input', () => { n = +regler.value; zeichne( true ); halt(); } );
	regler.addEventListener( 'change', merken );
	drei.addEventListener( 'change', () => { kurve(); zeichne( true ); merken(); } );
	// Die Knöpfe bei den Geschichten weiter unten: nach oben zur Bahn und los.
	document.querySelectorAll( '[data-lauf]' ).forEach( ( k ) => k.addEventListener( 'click', () => {
		waehle( +k.dataset.lauf ); merken();
		$( '.rennen__buehne' ).scrollIntoView( { behavior: ruhig.matches ? 'auto' : 'smooth', block: 'start' } );
		los.focus( { preventScroll: true } ); start();
	} ) );

	const bild = async () => {
		const v = verlauf( jahr, sieg() ), l = v[ n - 1 ], ende = n === letzte(), meister = ende && l.platz === 1, [ o, u ] = [ Math.max( 1, ...v.map( ( x ) => x.vor ) ), Math.max( 1, ...v.map( ( x ) => - x.vor ) ) ];
		const ging = await window.dctBild?.( {
			ueber: `Titelrennen ${ name( jahr ) }${ sieg() === 3 ? ', mit drei Punkten je Sieg' : '' }`, zahl: l.vor ? zahl( l.vor ) : `${ l.platz }.`, satz: meister ? `Meister, ${ abstand( l ) }` : ende ? titel( l, true ) : `Nach ${ n === 1 ? 'dem ersten Spiel' : `${ n } Spielen` }: ${ abstand( l ) }`, text: `Titelrennen ${ name( jahr ) }: ${ titel( l, ende ) }.`, url: link(), datei: `titelrennen-${ name( jahr ).replace( '/', '-' ) }`, farbe: l.vor < 0 ? '#c3cdc6' : undefined, grafikHoehe: 330,
			alt: `Vorsprung und Rückstand nach jedem Spiel der Saison ${ name( jahr ) }`,
			grafik: ( c, br, h, f ) => {
				const e = ( h - 44 ) / ( o + u ), b = br / v.length, mitte = o * e;
				c.fillStyle = f.DUMPF; c.fillRect( 0, mitte - 1, br, 2 );
				v.forEach( ( x, i ) => {
					c.globalAlpha = i < n ? 1 : .3;
					c.fillStyle = x.vor > 0 ? f.GRUEN : x.vor ? '#7c8b83' : f.GRAU;
					if ( x.vor ) c.fillRect( i * b + 2, x.vor > 0 ? mitte - x.vor * e : mitte, b - 4, Math.abs( x.vor ) * e ); else c.fillRect( i * b + 2, mitte - 5, b - 4, 10 );
				} );
				c.globalAlpha = 1; c.font = '500 26px Instrument'; c.textBaseline = 'alphabetic'; c.fillStyle = f.MATT;
				c.fillText( 'oben: Gladbach vorn, unten: im Rückstand', 0, h - 4 );
			},
		} );
		if ( ! ging ) status.textContent = 'Das Bild ließ sich in deinem Browser nicht erstellen. Der Link funktioniert.';
	};

	/* „#1976-77“, „#1976-77&spiel=20“, „#1976-77&spiel=20&punkte=3“ */
	const lesen = () => {
		const m = location.hash.match( /^#(\d{4})-\d\d(?:&spiel=(\d+))?(?:&punkte=(3))?$/ );
		if ( ! m || ! d.jahre[ m[ 1 ] ] ) return false;
		drei.checked = m[ 3 ] === '3';
		waehle( +m[ 1 ] );
		if ( m[ 2 ] ) { n = Math.min( letzte(), Math.max( 1, +m[ 2 ] ) ); zeichne( false ); halt(); }
		return true;
	};
	drei.checked = false;
	if ( ! lesen() ) { kurve(); zeichne( false ); }
	addEventListener( 'hashchange', lesen );
	document.querySelector( '.rennen' ).classList.add( 'ist-bereit' );
} )();
