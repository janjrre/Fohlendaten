/* Seite „Wo stand Gladbach?“: ein Kästchen antippen und sehen, wo Gladbach damals stand. Die Wahl steht nur in der Adresse, gespeichert wird nichts. */
( () => {
	const kopf = document.querySelector( '[data-wostand]' ), main = kopf?.parentElement;
	if ( ! kopf ) return;
	const d = JSON.parse( kopf.querySelector( 'script' ).textContent ), $ = ( s ) => kopf.querySelector( s ), $$ = ( s ) => [ ...kopf.querySelectorAll( s ) ];
	const feld = $( '.wostand__feld' ), status = $( '[role="status"]' ), laufen = $( '[data-laufen]' ), farben = $$( '[data-nur]' ), letzte = d.saisons.length - 1, HOCH = +feld.style.getPropertyValue( '--h' );
	const MONATE = [ 'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember' ];
	const wahl = { x: +feld.style.getPropertyValue( '--x' ), y: +feld.style.getPropertyValue( '--y' ), nur: -1 };
	let takt = 0, merker = 0;

	const saison = () => d.saisons[ wahl.x ], platz = () => saison().p[ wahl.y ];
	const stufe = ( p ) => { const i = d.bis.findIndex( ( b ) => p <= b ); return i < 0 ? d.bis.length : i; };
	const nach = ( n ) => n === 1 ? 'Nach dem ersten Spiel' : `Nach ${ n } Spielen`;
	const ende = ( x ) => x.e ? `Am Ende: ${ x.e }.` : 'Die Saison läuft noch.';
	const spiel = () => {
		const x = saison(), [ k, tore, gegen, tage ] = x.s.slice( 4 * wahl.y, 4 * wahl.y + 4 ), v = d.vereine[ k >> 1 ], heim = k % 2, t = new Date( ( x.los + tage * 86400 ) * 1000 );
		return { text: `${ tore }:${ gegen } ${ v[ heim ? 0 : 1 ] }`, tag: ` am ${ t.getUTCDate() }. ${ MONATE[ t.getUTCMonth() ] } ${ t.getUTCFullYear() }`, url: x.u && v[ 2 ] ? `${ d.adresse }${ x.t.replace( '/', '-' ) }/${ heim ? `gladbach-${ v[ 2 ] }` : `${ v[ 2 ] }-gladbach` }/` : '' };
	};

	const zeige = () => {
		const x = saison(), s = spiel(), p = platz(), b = $( '[data-zeigt="p"]' ), satz = $( '[data-zeigt="s"]' );
		$( '[data-zeigt="t"]' ).textContent = x.t;
		$( '[data-zeigt="nach"]' ).textContent = nach( wahl.y + 1 );
		b.textContent = p;
		b.className = `st-${ stufe( p ) }`;
		const a = document.createElement( s.url ? 'a' : 'span' );
		if ( s.url ) a.href = s.url;
		a.textContent = s.text;
		satz.replaceChildren( a, `${ s.tag }. ${ ende( x ) }` );
		feld.style.setProperty( '--x', wahl.x );
		feld.style.setProperty( '--y', wahl.y );
		$$( '[data-saison]' ).forEach( ( k ) => k.setAttribute( 'aria-disabled', +k.dataset.saison < 0 ? ! wahl.x : wahl.x === letzte ) );
		$$( '[data-spiel]' ).forEach( ( k ) => k.setAttribute( 'aria-disabled', +k.dataset.spiel < 0 ? ! wahl.y : wahl.y === x.p.length - 1 ) );
	};
	const adresse = () => `#${ saison().j }-${ wahl.y + 1 }`, link = () => `${ location.origin }${ location.pathname }${ location.search }${ adresse() }`;
	const kurz = () => `${ saison().t }, ${ nach( wahl.y + 1 ).replace( 'Nach', 'nach' ) }: Platz ${ platz() }`;
	/* Erst merken und ansagen, wenn Ruhe ist: Safari lässt nur 100 Adresswechsel in 30 Sekunden zu. */
	const setze = ( x, y, sagen = true ) => {
		wahl.x = Math.max( 0, Math.min( letzte, x ) );
		wahl.y = Math.max( 0, Math.min( saison().p.length - 1, y ) );
		zeige();
		clearTimeout( merker );
		status.textContent = '';
		merker = setTimeout( () => {
			history.replaceState( { eigen: 1 }, '', adresse() );
			if ( sagen ) { const s = document.createElement( 'span' ); s.className = 'screen-reader-text'; s.textContent = `${ kurz() }. ${ spiel().text }${ spiel().tag }. ${ ende( saison() ) }`; status.replaceChildren( s ); }
		}, 400 );
	};
	const halt = () => { clearInterval( takt ); takt = 0; laufen.textContent = 'Saison abspielen'; };
	const ausAdresse = () => {
		const [ , j, n ] = /^#(\d{4})(?:-(\d{1,2}))?$/.exec( location.hash ) ?? [], x = d.saisons.findIndex( ( s ) => s.j === +j );
		if ( x < 0 ) return false;
		halt();
		wahl.x = x;
		wahl.y = Math.max( 0, Math.min( saison().p.length, +( n ?? 99 ) ) - 1 );
		zeige();
		return true;
	};

	const hierher = ( e ) => {
		const r = feld.getBoundingClientRect();
		halt();
		setze( Math.floor( ( e.clientX - r.left ) / r.width * d.saisons.length ), Math.floor( ( e.clientY - r.top ) / r.height * HOCH ), false );
	};
	let davor = [ 0, 0 ];
	feld.addEventListener( 'pointerdown', ( e ) => { if ( e.button ) return; davor = [ wahl.x, wahl.y ]; feld.setPointerCapture?.( e.pointerId ); hierher( e ); } );
	// Übernimmt der Browser den Finger zum Scrollen, gilt wieder das alte Spiel.
	feld.addEventListener( 'pointercancel', () => setze( ...davor, false ) );
	feld.addEventListener( 'pointermove', ( e ) => { if ( feld.hasPointerCapture?.( e.pointerId ) ) hierher( e ); } );
	kopf.addEventListener( 'click', ( e ) => {
		const k = e.target.closest( 'button' );
		if ( ! k ) return;
		const t = k.dataset;
		if ( 'laufen' in t ) {
			if ( takt ) return halt();
			if ( wahl.y >= saison().p.length - 1 ) setze( wahl.x, 0, false );
			takt = setInterval( () => { const schluss = saison().p.length - 1; setze( wahl.x, wahl.y + 1, wahl.y + 1 >= schluss ); if ( wahl.y >= schluss ) halt(); }, 260 );
			laufen.textContent = 'Anhalten';
			return;
		}
		if ( 'nur' in t ) {
			wahl.nur = wahl.nur === +t.nur ? -1 : +t.nur;
			if ( wahl.nur < 0 ) delete feld.dataset.nur; else feld.dataset.nur = wahl.nur;
			farben.forEach( ( f ) => f.setAttribute( 'aria-pressed', +f.dataset.nur === wahl.nur ) );
			return;
		}
		if ( t.saison ) { halt(); setze( wahl.x + +t.saison, wahl.y ); }
		else if ( t.spiel ) { halt(); setze( wahl.x, wahl.y + +t.spiel ); }
		else if ( 'link' in t ) ( navigator.clipboard?.writeText( link() ) ?? Promise.reject() ).then( () => { status.textContent = 'Der Link ist kopiert.'; }, () => { status.textContent = link(); } );
		else if ( 'bild' in t ) teile();
	} );
	addEventListener( 'hashchange', ausAdresse );

	const TON = [ '#00803c', '#5cb283', '#b9dec7', '#e1e7e2', '#8d9a92', '#0a1210' ];
	const teile = async () => {
		halt();
		const x = saison(), satz = ende( x ).replace( /\.$/, '' );
		const ging = await window.dctBild?.( {
			ueber: `${ x.t }, ${ nach( wahl.y + 1 ).replace( 'Nach', 'nach' ) }`, zahl: `Platz ${ platz() }`, satz, text: `${ kurz() }. ${ satz }.`, url: link(), datei: `tabellenplatz-${ x.j }-${ wahl.y + 1 }`, grafikHoehe: 620,
			alt: `Alle Tabellenplätze von Gladbach seit 1965 in einem Bild, eine Säule je Saison. Markiert ist ${ kurz() }.`,
			grafik: ( c, b, h, f ) => {
				const w = b / d.saisons.length, z = h / HOCH;
				c.fillStyle = f.WEISS; c.fillRect( -12, -12, b + 24, h + 24 );
				d.saisons.forEach( ( s, i ) => s.p.forEach( ( p, k ) => { const schmal = s.l === 1 ? .88 : .4; c.fillStyle = TON[ stufe( p ) ]; c.fillRect( ( i + ( 1 - schmal ) / 2 ) * w, k * z, w * schmal, z + .4 ); } ) );
				const m = [ wahl.x * w - 9, wahl.y * z - 9, w + 18, z + 18 ];
				c.strokeStyle = f.WEISS; c.lineWidth = 15; c.strokeRect( ...m );
				c.strokeStyle = '#0a1210'; c.lineWidth = 7; c.strokeRect( ...m );
			},
		} );
		if ( ! ging ) status.textContent = 'Das Bild ließ sich in deinem Browser nicht erstellen. Der Link funktioniert.';
	};

	farben.forEach( ( f ) => { f.disabled = false; } );
	if ( ! ausAdresse() ) zeige();
	main.classList.add( 'ist-bereit' );
} )();
