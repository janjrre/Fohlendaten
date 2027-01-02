/* Seite „Am Wetter lag es nicht“: Temperatur einstellen und sehen, wie Gladbach an solchen Tagen gespielt hat. Die Wahl steht nur in der Adresse, gespeichert wird nichts. */
( () => {
	const kopf = document.querySelector( '[data-wetter]' ), main = kopf?.parentElement;
	if ( ! kopf ) return;
	const d = JSON.parse( kopf.querySelector( 'script' ).textContent ), $ = ( s ) => kopf.querySelector( s ), $$ = ( s ) => [ ...kopf.querySelectorAll( s ) ];
	const rohr = $( '.wetter__rohr' ), regler = $( 'input' ), feld = $( '.wetter__saeulen' ), status = $( '[role="status"]' ), zahl = d.grade.length;
	const MONATE = [ 'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember' ];
	const WORT = [ 'null', 'eins', 'zwei', 'drei', 'vier', 'fünf', 'sechs', 'sieben', 'acht', 'neun', 'zehn', 'elf', 'zwölf' ];
	let x = +regler.value - d.von, merker = 0;

	const grad = ( g ) => `${ g < 0 ? 'minus ' : '' }${ Math.abs( g ) } Grad`, kurz = ( g ) => `${ g < 0 ? '−' : '' }${ Math.abs( g ) }°`;
	const mal = ( n ) => n < 13 ? `${ WORT[ n ] }mal` : `${ n }-mal`;
	const reihe = ( t ) => t.length > 1 ? `${ t.slice( 0, -1 ).join( ', ' ) } und ${ t[ t.length - 1 ] }` : t[ 0 ];
	const teile = ( e ) => {
		const wort = ( z, ein ) => Math.max( e[ 0 ], e[ 1 ], e[ 2 ] ) > 12 ? z : ( z === 1 ? ein : WORT[ z ] );
		return [ `${ wort( e[ 0 ], 'ein' ) } Sieg${ e[ 0 ] === 1 ? '' : 'e' }`, `${ wort( e[ 1 ], 'ein' ) } Remis`, `${ wort( e[ 2 ], 'eine' ) } Niederlage${ e[ 2 ] === 1 ? '' : 'n' }` ].filter( ( t, i ) => e[ i ] );
	};
	/* Genau wie dct_wetter_satz() in inc/wetter.php. */
	const satz = ( g, e ) => {
		const n = e[ 0 ] + e[ 1 ] + e[ 2 ], bei = `Bei ${ grad( g ) } hat Gladbach `, arten = [ 0, 1, 2 ].filter( ( i ) => e[ i ] );
		if ( ! n ) return `${ bei }noch nie gespielt.`;
		if ( n === 1 ) return `${ bei }erst einmal gespielt: ${ [ 'ein Sieg', 'ein Remis', 'eine Niederlage' ][ arten[ 0 ] ] }.`;
		if ( arten.length === 1 && e[ 1 ] ) return `${ bei }${ mal( n ) } gespielt, und ${ n === 2 ? 'beide' : 'alle' } Spiele endeten unentschieden.`;
		if ( arten.length === 1 ) return `${ bei }${ mal( n ) } gespielt und ${ n === 2 ? 'beide Male' : 'jedes Mal' } ${ e[ 0 ] ? 'gewonnen' : 'verloren' }.`;
		return `${ bei }${ mal( n ) } gespielt: ${ reihe( teile( e ) ) }.`;
	};
	/* Genau wie dct_wetter_quote() in inc/wetter.php. */
	const quote = ( e ) => {
		const n = e[ 0 ] + e[ 1 ] + e[ 2 ], hier = Math.round( 100 * e[ 0 ] / n );
		return n < 10 ? '' : `Das sind ${ hier } Prozent Siege, über alle Spiele sind es ${ hier === d.sieg ? 'genauso viele' : d.sieg }.`;
	};
	const tag = ( t ) => `${ t % 100 }. ${ MONATE[ Math.floor( t / 100 ) % 100 - 1 ] } ${ Math.floor( t / 10000 ) }`;

	const zeige = () => {
		const g = d.von + x, e = d.grade[ x ], n = e[ 0 ] + e[ 1 ] + e[ 2 ], remis = n && ! e[ 0 ] && ! e[ 2 ];
		rohr.style.setProperty( '--x', x );
		regler.value = g;
		regler.setAttribute( 'aria-valuetext', grad( g ) );
		$( '[data-zeigt="g"]' ).textContent = kurz( g );
		$( '[data-zeigt="s"]' ).textContent = satz( g, e );
		$( '[data-zeigt="p"]' ).textContent = quote( e );
		[ 3, 4 ].forEach( ( i ) => {
			const k = $( `[data-zeigt="${ i }"]` ), s = e[ i ];
			k.hidden = ! s;
			k.classList.toggle( 'ist-u', remis );
			if ( ! s ) return;
			const a = document.createElement( s[ 2 ] ? 'a' : 'b' ), w = document.createElement( 'span' );
			if ( s[ 2 ] ) a.href = s[ 2 ];
			a.textContent = s[ 0 ];
			w.textContent = tag( s[ 1 ] );
			k.querySelector( 'dt' ).textContent = n === 1 ? 'Dieses Spiel war es' : ( remis ? [ 'Das eine Spiel', 'Das andere Spiel' ] : [ 'Am schönsten', 'Am schlimmsten' ] )[ i - 3 ];
			k.querySelector( 'dd' ).replaceChildren( a, ' ', w );
		} );
		$$( '[data-schritt]' ).forEach( ( k ) => k.setAttribute( 'aria-disabled', +k.dataset.schritt < 0 ? ! x : x === zahl - 1 ) );
	};
	const adresse = () => `#grad-${ d.von + x < 0 ? 'minus-' : '' }${ Math.abs( d.von + x ) }`, link = () => `${ location.origin }${ location.pathname }${ location.search }${ adresse() }`;
	/* Erst merken und ansagen, wenn Ruhe ist: Safari lässt nur 100 Adresswechsel in zehn Sekunden zu. */
	const setze = ( neu, sagen = true ) => {
		neu = Math.max( 0, Math.min( zahl - 1, neu ) );
		if ( neu === x ) return;
		x = neu;
		zeige();
		clearTimeout( merker );
		status.textContent = '';
		merker = setTimeout( () => {
			history.replaceState( { eigen: 1 }, '', adresse() );
			if ( sagen ) { const s = document.createElement( 'span' ); s.className = 'screen-reader-text'; s.textContent = `${ satz( d.von + x, d.grade[ x ] ) } ${ quote( d.grade[ x ] ) }`.trim(); status.replaceChildren( s ); }
		}, 400 );
	};
	const ausAdresse = () => {
		const [ , minus, g ] = /^#grad-(minus-)?(\d{1,2})$/.exec( location.hash ) ?? [], neu = ( minus ? -g : +g ) - d.von;
		if ( ! d.grade[ neu ] ) return false;
		x = neu;
		zeige();
		return true;
	};

	const alsBild = async () => {
		const g = d.von + x, e = d.grade[ x ], n = e[ 0 ] + e[ 1 ] + e[ 2 ], hoch = Math.max( ...d.grade.map( ( s ) => s[ 0 ] + s[ 1 ] + s[ 2 ] ) );
		const ging = await window.dctBild?.( {
			ueber: n ? `${ n } Gladbach-Spiel${ n === 1 ? '' : 'e' } bei` : 'Gladbach bei', zahl: kurz( g ), satz: n ? reihe( teile( e ) ).replace( /^./, ( b ) => b.toUpperCase() ) : 'Seit 1965 noch kein Spiel', text: satz( g, e ), url: link(), datei: `gladbach-bei-${ adresse().slice( 6 ) }-grad`, grafikHoehe: 560,
			alt: `Säulen zeigen, bei welcher Temperatur Gladbach seit 1965 gespielt hat. Markiert sind ${ grad( g ) }.`,
			grafik: ( c, b, h, f ) => {
				const w = b / zahl, unten = h - 120, mitte = ( x + .5 ) * w, y = unten + 34;
				d.grade.forEach( ( s, i ) => {
					let oben = unten;
					c.globalAlpha = i === x ? 1 : .45;
					[ '#46c983', '#c3cdc6', '#6d8075' ].forEach( ( farbe, j ) => { const t = s[ j ] / hoch * ( unten - 20 ); oben -= t; c.fillStyle = farbe; c.fillRect( i * w + w * .12, oben, w * .76, t ); } );
				} );
				c.globalAlpha = 1;
				c.font = '600 30px Instrument, sans-serif';
				c.textAlign = 'left';
				[ 'Siege', 'Remis', 'Niederlagen' ].forEach( ( wort, i ) => { c.fillStyle = [ '#46c983', '#c3cdc6', '#6d8075' ][ i ]; c.fillRect( 0, 6 + i * 44, 26, 26 ); c.fillStyle = f.WEISS; c.fillText( wort, 40, 30 + i * 44 ); } );
				c.fillStyle = c.strokeStyle = f.WEISS;
				c.fillRect( 0, y - 11, mitte, 22 );
				c.lineWidth = 4;
				c.strokeRect( 0, y - 11, b, 22 );
				[ [ 0, 26, f.WEISS ], [ mitte, 27, f.WEISS ], [ mitte, 22, '#0a1210' ], [ mitte, 14, f.WEISS ] ].forEach( ( [ m, r, farbe ] ) => { c.fillStyle = farbe; c.beginPath(); c.arc( m, y, r, 0, 7 ); c.fill(); } );
				c.fillStyle = f.WEISS;
				c.font = '600 30px Instrument, sans-serif';
				c.textAlign = 'center';
				d.grade.forEach( ( s, i ) => { if ( ( d.von + i ) % 10 === 0 ) c.fillText( kurz( d.von + i ), ( i + .5 ) * w, h - 8 ); } );
			},
		} );
		if ( ! ging ) status.textContent = 'Das Bild ließ sich in deinem Browser nicht erstellen. Der Link funktioniert.';
	};

	regler.addEventListener( 'input', () => setze( +regler.value - d.von ) );
	const hierher = ( e ) => { const r = feld.getBoundingClientRect(); setze( Math.floor( ( e.clientX - r.left ) / r.width * zahl ) ); };
	let davor = x;
	feld.addEventListener( 'pointerdown', ( e ) => { if ( e.button ) return; davor = x; feld.setPointerCapture?.( e.pointerId ); hierher( e ); } );
	// Übernimmt der Browser den Finger zum Scrollen, gilt wieder die alte Temperatur.
	feld.addEventListener( 'pointercancel', () => setze( davor, false ) );
	feld.addEventListener( 'pointermove', ( e ) => { if ( feld.hasPointerCapture?.( e.pointerId ) ) hierher( e ); } );
	kopf.addEventListener( 'click', ( e ) => {
		const k = e.target.closest( 'button' );
		if ( ! k ) return;
		if ( k.dataset.schritt ) setze( x + +k.dataset.schritt );
		else if ( 'link' in k.dataset ) ( navigator.clipboard?.writeText( link() ) ?? Promise.reject() ).then( () => { status.textContent = 'Der Link ist kopiert.'; }, () => { status.textContent = link(); } );
		else if ( 'bild' in k.dataset ) alsBild();
	} );
	/* Wer mit einer Temperatur in der Adresse kommt, landet gleich beim Thermometer. */
	const hin = () => rohr.scrollIntoView( { block: 'start' } );
	addEventListener( 'hashchange', () => { if ( ausAdresse() ) hin(); } );

	const da = ausAdresse();
	if ( ! da ) zeige();
	main.classList.add( 'ist-bereit' );
	if ( da && performance.getEntriesByType?.( 'navigation' )[ 0 ]?.type !== 'reload' && ! scrollY ) hin();
} )();
