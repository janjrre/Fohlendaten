// Prüft, was man beim Entwerfen nicht sieht: den Kontrastmodus von Windows, den Fokusrahmen der Tastatur, große Schrift im Browser und weite Abstände. Läuft dabei etwas über oder übereinander?
// node lesbarkeit.mjs [chromium|firefox|webkit]   Umgebung: BASIS, SEITEN, KEKS, PROXY, PLAYWRIGHT, CHROME
import { createRequire } from 'node:module';
const pw = createRequire( import.meta.url )( process.env.PLAYWRIGHT || 'playwright' );
const art = process.argv[ 2 ] || 'chromium', BASIS = process.env.BASIS || 'http://127.0.0.1:8099', seiten = ( process.env.SEITEN || '/' ).split( ' ' );
const start = ( mehr = [] ) => pw[ art ].launch( art === 'chromium' ? { executablePath: process.env.CHROME || undefined, args: [ '--no-sandbox', ...mehr ], proxy: process.env.PROXY ? { server: process.env.PROXY } : undefined } : {} );
let fehler = 0;
const melde = ( ...t ) => { fehler++; console.log( 'FEHLER', art, ...t ); };
const auf = async ( b, opt ) => {
	const c = await b.newContext( { reducedMotion: 'reduce', ...opt } );
	if ( process.env.KEKS ) await c.addCookies( [ { name: process.env.KEKS.split( '=' )[ 0 ], value: process.env.KEKS.split( '=' ).slice( 1 ).join( '=' ), url: BASIS } ] );
	return c.newPage();
};

// Schrift und Linien müssen sich im Kontrastmodus vom Grund abheben, auch wenn eine Grafik ihre eigenen Farben behält. Gesperrte Knöpfe dürfen grau sein, dafür hat das System eine eigene Farbe (WCAG 1.4.3 nimmt sie aus).
const blass = () => {
	const zahlen = ( s ) => { const m = s.match( /[\d.]+/g ) || [ 0, 0, 0, 0 ]; return [ +m[ 0 ], +m[ 1 ], +m[ 2 ], m[ 3 ] === undefined ? 1 : +m[ 3 ] ]; };
	const hell = ( c ) => { const [ r, g, b ] = c.map( ( x ) => ( x /= 255, x <= .04045 ? x / 12.92 : ( ( x + .055 ) / 1.055 ) ** 2.4 ) ); return .2126 * r + .7152 * g + .0722 * b; };
	const kontrast = ( a, b ) => { const [ x, y ] = [ hell( a ), hell( b ) ].sort( ( p, q ) => q - p ); return ( x + .05 ) / ( y + .05 ); };
	const grund = ( e ) => { for ( let x = e; x; x = x.parentElement ) { const s = getComputedStyle( x ), c = zahlen( s.backgroundColor ); if ( c[ 3 ] > .95 ) return c; if ( s.backgroundImage !== 'none' ) return null; } return matchMedia( '(prefers-color-scheme: dark)' ).matches ? [ 0, 0, 0 ] : [ 255, 255, 255 ]; };
	const name = ( e ) => `${ e.parentElement.className } > ${ e.tagName.toLowerCase() }.${ e.getAttribute( 'class' ) || '' }`, raus = new Set();
	const lauf = document.createTreeWalker( document.body, NodeFilter.SHOW_TEXT );
	while ( lauf.nextNode() ) {
		const e = lauf.currentNode.parentElement, g = lauf.currentNode.data.trim() && e.checkVisibility( { visibilityProperty: true, opacityProperty: true } ) && ! e.closest( 'svg, script, style, noscript, option, .screen-reader-text, [aria-pressed="true"], [aria-disabled="true"], :checked + *' ) && grund( e );
		if ( g && kontrast( zahlen( getComputedStyle( e ).color ), g ) < 4.5 ) raus.add( `${ name( e ) } „${ lauf.currentNode.data.trim().slice( 0, 30 ) }“` );
	}
	for ( const p of document.querySelectorAll( ':is(.raetsel__linie, .abpfiff__feld, .lage__linie) path:not(.hilfe, .ist-danach, .ist-danach *)' ) ) {
		const g = grund( p.closest( 'div' ) );
		if ( g && kontrast( zahlen( getComputedStyle( p ).stroke ), g ) < 3 ) raus.add( name( p ) + ' Linie' );
	}
	// Ein Farbkästchen in einer Legende muss man sehen, entweder an seiner Farbe oder an seinem Rand.
	for ( const e of document.querySelectorAll( ':is([class*="legende"], .chancen__namen, .lage__zahlen) :is(li, span)' ) ) {
		const k = getComputedStyle( e, '::before' ), g = grund( e );
		if ( k.content !== '""' || k.display === 'none' || ! g || ! e.checkVisibility() || k.outlineStyle !== 'none' || parseFloat( k.borderTopWidth ) || k.backgroundImage !== 'none' ) continue;
		if ( zahlen( k.backgroundColor )[ 3 ] < .1 || kontrast( zahlen( k.backgroundColor ), g ) < 1.3 ) raus.add( name( e ) + ' Farbkästchen fehlt' );
	}
	return [ ...raus ];
};
const b = await start();
// Safari kennt keinen Kontrastmodus.
for ( const colorScheme of art === 'webkit' ? [] : [ 'light', 'dark' ] ) {
	const p = await auf( b, { viewport: { width: 1280, height: 900 }, forcedColors: 'active', colorScheme } );
	for ( const s of seiten ) {
		await p.goto( BASIS + s, { waitUntil: 'load' } );
		( await p.evaluate( blass ) ).forEach( ( x ) => melde( 'Kontrastmodus', colorScheme, s, x ) );
	}
}
// Im Kontrastmodus darf keine Säule, kein Balken und kein Zeichen verschwinden, und was gewählt ist, muss anders aussehen als der Rest. Verläufe auf Fotos sind nur Zierde.
const formen = () => {
	const zahlen = ( s ) => { const m = s.match( /[\d.]+/g ) || [ 0, 0, 0, 0 ]; return [ m.slice( 0, 3 ).join(), +( m[ 3 ] ?? 1 ) ]; }, zeigt = ( e ) => e.checkVisibility( { visibilityProperty: true, opacityProperty: true } );
	const grund = ( e ) => { for ( ; e; e = e.parentElement ) { const c = zahlen( getComputedStyle( e ).backgroundColor ); if ( c[ 1 ] > .95 ) return c[ 0 ]; } return '255,255,255'; };
	const ort = ( e ) => { const w = []; for ( ; e !== document.body; e = e.parentElement ) w.unshift( [ ...e.parentElement.children ].indexOf( e ) ); return w.join( '/' ); };
	const klasse = ( e ) => { const k = e.closest( '[class]:not([class=""])' ); return `${ k?.getAttribute( 'class' ) } ${ k === e ? '' : e.tagName.toLowerCase() }`.trim(); };
	const gemalt = {}, gleich = new Set();
	for ( const e of document.querySelectorAll( 'body *' ) ) {
		if ( e.closest( 'svg, script, style, noscript, .screen-reader-text, .tore, [class*="foto"], .aufmacher__bild, .quizseite__bild' ) || ! zeigt( e ) ) continue;
		const r = e.getBoundingClientRect();
		for ( const teil of [ '', '::before', '::after' ] ) {
			const k = getComputedStyle( e, teil || null );
			if ( teil ? k.content !== '""' || k.display === 'none' : e.textContent.trim() || r.width < 2 || r.height < 2 || e.matches( 'img, input, video, dialog' ) || e.querySelector( 'img, svg, input' ) ) continue;
			const unten = grund( teil ? e : e.parentElement ), [ farbe, deckt ] = zahlen( k.backgroundColor );
			gemalt[ ort( e ) + teil ] = [ klasse( e ) + teil, deckt > .1 && farbe !== unten || k.backgroundImage !== 'none' || k.outlineStyle !== 'none' && parseFloat( k.outlineWidth ) > 0 || [ 'Top', 'Right', 'Bottom', 'Left' ].some( ( x ) => parseFloat( k[ `border${ x }Width` ] ) && zahlen( k[ `border${ x }Color` ] )[ 1 ] > .1 && zahlen( k[ `border${ x }Color` ] )[ 0 ] !== unten ) ];
		}
	}
	const bild = ( e ) => [ e, ...e.children ].map( ( x ) => [ null, '::before', '::after' ].map( ( teil ) => { const k = getComputedStyle( x, teil ); return teil && k.content === 'none' ? '' : [ k.color, k.backgroundColor, k.backgroundImage, k.borderTopWidth, k.borderBottomWidth, k.borderBottomColor, k.outlineStyle, k.textDecorationLine, k.fontWeight, teil && k.content ].join(); } ).join( '|' ) ).join( '\n' );
	for ( const e of document.querySelectorAll( '[aria-pressed="true"], [aria-selected="true"], input:checked' ) ) {
		const feld = e.matches( 'input' ), da = feld ? e.nextElementSibling : e, art = e.hasAttribute( 'aria-pressed' ) ? 'aria-pressed' : 'aria-selected';
		const daneben = [ ...e.closest( 'ul, ol, [role="group"], fieldset, p, div' ).querySelectorAll( feld ? 'input:not(:checked) + *' : `[${ art }="false"]` ) ].find( zeigt );
		if ( da && daneben && zeigt( da ) && bild( da ) === bild( daneben ) ) gleich.add( `${ klasse( da ) } „${ da.textContent.trim().slice( 0, 30 ) }“` );
	}
	return { gemalt, gleich: [ ...gleich ] };
};
// Im Kontrastmodus legt der Browser hinter jede Zeile eine Fläche, so hoch wie die Schrift. Bei großer Schrift mit engem Zeilenabstand deckt sie die Zeile darüber zu. Ab einem Viertel der Zeile zählt es, dann hilft „forced-color-adjust: none“ an der großen Schrift.
const zugedeckt = () => {
	const lauf = document.createTreeWalker( document.body, NodeFilter.SHOW_TEXT ), stelle = document.createRange(), zeilen = [], raus = new Set();
	const versteckt = ( e ) => { for ( ; e && e !== document.body; e = e.parentElement ) if ( getComputedStyle( e ).clipPath !== 'none' || getComputedStyle( e ).clip !== 'auto' || e.clientWidth === 1 ) return true; };
	const ebene = ( e ) => { for ( ; e && e !== document.body; e = e.parentElement ) { const k = getComputedStyle( e ); if ( k.position !== 'static' ) return ( +k.zIndex || 0 ) + .5; } return 0; };
	while ( lauf.nextNode() ) {
		const text = lauf.currentNode.data.trim(), e = lauf.currentNode.parentElement;
		if ( ! text || e.closest( 'script, style, noscript, svg, select, .screen-reader-text' ) || ! e.checkVisibility( { visibilityProperty: true, opacityProperty: true } ) || versteckt( e ) ) continue;
		const k = getComputedStyle( e );
		stelle.selectNodeContents( lauf.currentNode );
		for ( const r of stelle.getClientRects() ) if ( r.width > 2 ) zeilen.push( { e, r, text: text.slice( 0, 24 ), gross: parseFloat( k.fontSize ), ebene: ebene( e ), flaeche: k.forcedColorAdjust !== 'none' } );
	}
	zeilen.forEach( ( g, i ) => g.gross >= 26 && g.flaeche && zeilen.forEach( ( k, j ) => {
		if ( k.gross > g.gross * .8 || k.e.contains( g.e ) || g.e.contains( k.e ) || ! ( g.ebene > k.ebene || g.ebene === k.ebene && i > j ) ) return;
		const oben = k.r.top + k.r.height * .22, unten = k.r.bottom - k.r.height * .22;
		if ( Math.min( unten, g.r.bottom ) - Math.max( oben, g.r.top ) > ( unten - oben ) / 4 && Math.min( k.r.right, g.r.right ) - Math.max( k.r.left, g.r.left ) > 3 ) raus.add( `„${ g.text }“ deckt „${ k.text }“ zu` );
	} ) );
	return [ ...raus ];
};
if ( art === 'chromium' ) {
	const p = await auf( b, { viewport: { width: 1280, height: 900 }, reducedMotion: 'reduce' } );
	for ( const s of seiten ) {
		await p.emulateMedia( { forcedColors: 'none' } );
		await p.goto( BASIS + s, { waitUntil: 'load' } );
		const vorher = await p.evaluate( formen );
		await p.emulateMedia( { forcedColors: 'active' } );
		const nachher = await p.evaluate( formen );
		new Set( Object.entries( vorher.gemalt ).filter( ( [ ort, [ , da ] ] ) => da && nachher.gemalt[ ort ]?.[ 1 ] === false ).map( ( [ , [ name ] ] ) => name ) ).forEach( ( x ) => melde( 'Kontrastmodus', s, `verschwindet: ${ x }` ) );
		nachher.gleich.filter( ( x ) => ! vorher.gleich.includes( x ) ).forEach( ( x ) => melde( 'Kontrastmodus', s, `gewählt sieht aus wie nicht gewählt: ${ x }` ) );
		for ( const width of [ 1280, 390 ] ) {
			await p.setViewportSize( { width, height: 900 } );
			( await p.evaluate( zugedeckt ) ).forEach( ( x ) => melde( 'Kontrastmodus', s, width, x ) );
		}
		await p.setViewportSize( { width: 1280, height: 900 } );
	}
}
// Der Fokusrahmen muss auf seinem Grund zu sehen sein. Er sitzt am Element selbst, an einem Kasten darum oder am Text daneben.
const rahmen = () => {
	const zahlen = ( s ) => s.match( /[\d.]+/g ).map( Number ), hell = ( s ) => { const [ r, g, b ] = zahlen( s ).map( ( x ) => ( x /= 255, x <= .04045 ? x / 12.92 : ( ( x + .055 ) / 1.055 ) ** 2.4 ) ); return .2126 * r + .7152 * g + .0722 * b; };
	const grund = ( e ) => { for ( ; e; e = e.parentElement ) { const c = getComputedStyle( e ).backgroundColor; if ( ( zahlen( c )[ 3 ] ?? 1 ) > .9 ) return c; } return matchMedia( '(prefers-color-scheme: dark)' ).matches && matchMedia( '(forced-colors: active)' ).matches ? 'rgb(0,0,0)' : 'rgb(255,255,255)'; };
	const raus = new Set();
	for ( const e of document.querySelectorAll( 'a[href], button, input, select, summary, [tabindex="0"]' ) ) {
		if ( ! e.checkVisibility() || e.disabled || e.closest( '.screen-reader-text' ) ) continue;
		e.focus( { preventScroll: true } );
		if ( document.activeElement !== e ) continue;
		const orte = [ e, e.nextElementSibling, ...[ 1, 2, 3, 4 ].reduce( ( l ) => [ ...l, ( l.at( -1 ) || e ).parentElement ], [] ) ].filter( Boolean );
		let da = null;
		for ( const o of orte ) for ( const teil of [ null, '::before', '::after' ] ) {
			const k = getComputedStyle( o, teil );
			if ( ! da && k.outlineStyle !== 'none' && parseFloat( k.outlineWidth ) && k.opacity !== '0' && ( ! teil || k.content !== 'none' ) ) da = [ k, parseFloat( k.outlineOffset ) < 0 ? grund( o ) : grund( teil ? o : o.parentElement ) ];
		}
		// Regler wie bei „Minute für Minute“: Den Rahmen trägt der gezeichnete Knopf daneben.
		if ( ! da ) for ( const o of e.parentElement.children ) for ( const teil of [ null, '::after' ] ) { const k = getComputedStyle( o, teil ); if ( ! da && k.outlineStyle !== 'none' && parseFloat( k.outlineWidth ) ) da = [ k, grund( o.parentElement ) ]; }
		const name = `${ e.parentElement.closest( '[class]' )?.getAttribute( 'class' ) } > ${ e.tagName.toLowerCase() } „${ ( e.getAttribute( 'aria-label' ) || e.textContent ).trim().replace( /\s+/g, ' ' ).slice( 0, 30 ) }“`;
		if ( ! da ) { raus.add( 'kein Fokusrahmen: ' + name ); continue; }
		const [ x, y ] = [ hell( da[ 0 ].outlineColor ), hell( da[ 1 ] ) ].sort( ( p, q ) => q - p );
		if ( ( x + .05 ) / ( y + .05 ) < 3 ) raus.add( `Fokusrahmen ${ da[ 0 ].outlineColor } auf ${ da[ 1 ] }: ${ name }` );
	}
	return [ ...raus ].slice( 0, 6 );
};
// Nur Chromium zeigt den Rahmen auch dann, wenn das Skript den Fokus setzt.
for ( const [ name, opt ] of art === 'chromium' ? [ [ 'normal', {} ], [ 'Kontrastmodus hell', { forcedColors: 'active', colorScheme: 'light' } ], [ 'Kontrastmodus dunkel', { forcedColors: 'active', colorScheme: 'dark' } ] ] : [] ) {
	const p = await auf( b, { viewport: { width: 390, height: 844 }, ...opt } );
	for ( const s of seiten ) {
		await p.goto( BASIS + s, { waitUntil: 'load' } );
		await p.keyboard.press( 'Tab' );
		( await p.evaluate( rahmen ) ).forEach( ( x ) => melde( name, s, x ) );
	}
}
await b.close();

// Läuft etwas über den Rand, oder schneidet ein Kasten seinen Text ab? Unsichtbares für Vorleseprogramme und Bilder aus Kästchen dürfen das.
const eng = () => {
	const raus = [], text = ( e ) => `${ e.tagName.toLowerCase() }.${ e.className } „${ e.textContent.trim().replace( /\s+/g, ' ' ).slice( 0, 40 ) }“`;
	const klemmt = ( e ) => { for ( e = e.parentElement; e && e !== document.body; e = e.parentElement ) if ( getComputedStyle( e ).overflowX !== 'visible' ) return true; };
	const mehr = document.scrollingElement.scrollWidth - innerWidth;
	if ( mehr > 3 ) raus.push( `${ mehr } px zu breit: ` + [ ...document.querySelectorAll( 'body *' ) ].filter( ( e ) => e.checkVisibility() && e.getBoundingClientRect().right > innerWidth + 1 && ! klemmt( e ) ).slice( 0, 3 ).map( text ).join( ', ' ) );
	for ( const e of document.querySelectorAll( 'main *, footer *' ) ) {
		const s = getComputedStyle( e );
		if ( s.overflowX !== 'hidden' || s.visibility === 'hidden' || ! e.checkVisibility() || e.clientWidth < 3 || e.closest( '.screen-reader-text, .dcw-diagramm, .feld, svg, select' ) || ! e.textContent.trim() ) continue;
		if ( e.scrollWidth > e.clientWidth + 3 ) raus.push( 'abgeschnitten: ' + text( e ) );
	}
	// Ein Wort darf nur mit Trennstrich umbrechen. Zahlen kennen keine Silben, deshalb zählen auch sie.
	const gang = document.createTreeWalker( document.querySelector( 'main' ), NodeFilter.SHOW_TEXT ), stueck = document.createRange();
	while ( gang.nextNode() ) {
		const t = gang.currentNode, e = t.parentElement, k = getComputedStyle( e );
		if ( e.closest( 'script, style, noscript, .screen-reader-text' ) || e.clientWidth === 1 || ! e.checkVisibility() ) continue;
		stueck.selectNodeContents( t );
		if ( stueck.getBoundingClientRect().height < parseFloat( k.fontSize ) * 1.5 ) continue;
		for ( const w of t.data.matchAll( /[\p{L}\d]{4,}/gu ) ) {
			stueck.setStart( t, w.index ); stueck.setEnd( t, w.index + w[ 0 ].length );
			const oben = [ ...stueck.getClientRects() ].filter( ( r ) => r.width > 1 ).map( ( r ) => r.top );
			if ( oben.length > 1 && Math.max( ...oben ) - Math.min( ...oben ) > parseFloat( k.fontSize ) * .5 && ! ( k.hyphens === 'auto' && w[ 0 ].length > 5 ) && t.data[ w.index - 1 ] !== '\u00ad' ) raus.push( `zerbrochen: „${ w[ 0 ] }“ in ${ e.parentElement.className || e.parentElement.tagName } > ${ e.tagName.toLowerCase() }` );
		}
	}
	// In einem Suchfeld oder bei einer Adresse muss man lesen können, was man tippt.
	for ( const e of document.querySelectorAll( 'input:is([type="search"], [type="email"], [type="text"]:not([maxlength])), textarea' ) ) {
		const k = getComputedStyle( e ), platz = e.clientWidth - parseFloat( k.paddingLeft ) - parseFloat( k.paddingRight );
		if ( e.checkVisibility( { visibilityProperty: true, opacityProperty: true } ) && ! e.closest( '.screen-reader-text, [aria-hidden="true"]' ) && e.clientWidth > 1 && platz < parseFloat( k.fontSize ) * 4.5 ) raus.push( `Feld zu schmal: „${ e.name || e.id }“ hat ${ Math.round( platz ) } px für den Text` );
	}
	const verdeckt = ( e ) => { for ( ; e && e !== document.body; e = e.parentElement ) if ( getComputedStyle( e ).clipPath !== 'none' || e.clientWidth === 1 ) return true; };
	// Zwei Texte liegen übereinander, wenn sich ihre Buchstaben in beide Richtungen überdecken.
	const worte = [], lauf = document.createTreeWalker( document.querySelector( 'main' ), NodeFilter.SHOW_TEXT ), bereich = document.createRange();
	while ( lauf.nextNode() ) {
		const e = lauf.currentNode.parentElement;
		if ( ! lauf.currentNode.data.trim() || ! e.checkVisibility( { visibilityProperty: true, opacityProperty: true } ) || e.closest( '.screen-reader-text, script, style, noscript, select, [popover], .vergleich' ) || klemmt( e ) || verdeckt( e ) || e.closest( '.chronik__achse' ) ) continue;
		bereich.selectNodeContents( lauf.currentNode );
		// Die Zeile ist höher als ihre Buchstaben, deshalb zählt nur die Mitte.
		for ( const r of bereich.getClientRects() ) if ( r.width > 2 && r.height > 4 ) worte.push( [ e, r.left, r.right, r.top + r.height * .25, r.bottom - r.height * .25, lauf.currentNode.data.trim().slice( 0, 20 ) ] );
	}
	worte.sort( ( a, c ) => a[ 3 ] - c[ 3 ] );
	worte.forEach( ( a, i ) => {
		for ( let j = i + 1; j < worte.length && worte[ j ][ 3 ] < a[ 4 ]; j++ ) {
			const c = worte[ j ];
			if ( a[ 0 ] !== c[ 0 ] && Math.min( a[ 2 ], c[ 2 ] ) - Math.max( a[ 1 ], c[ 1 ] ) > 1 && Math.min( a[ 4 ], c[ 4 ] ) - Math.max( a[ 3 ], c[ 3 ] ) > 1 ) raus.push( `übereinander: „${ a[ 5 ] }“ und „${ c[ 5 ] }“ in ${ a[ 0 ].parentElement.className || a[ 0 ].className }` );
		}
	} );
	return raus.slice( 0, 6 );
};
// Die Schriftgröße lässt sich nur in Chromium von außen ändern. Die weiten Abstände stammen aus WCAG 1.4.12.
const WEIT = '*{line-height:1.5!important;letter-spacing:.12em!important;word-spacing:.16em!important}p{margin-bottom:2em!important}';
for ( const [ name, px, css ] of [ [ 'Schrift 200 %', 32 ], [ 'Schrift 150 %', 24 ], [ 'weite Abstände', 0, WEIT ] ].filter( ( r ) => art === 'chromium' || ! r[ 1 ] ) ) {
	const g = await start( px ? [ `--blink-settings=defaultFontSize=${ px }` ] : [] ), p = await auf( g, { viewport: { width: 390, height: 844 } } );
	for ( const s of seiten ) {
		await p.goto( BASIS + s, { waitUntil: 'load' } );
		if ( css ) await p.addStyleTag( { content: css } );
		await p.evaluate( () => document.fonts.ready );
		await p.waitForTimeout( 100 );
		( await p.evaluate( eng ) ).filter( ( x ) => px || ! x.startsWith( 'zerbrochen' ) ).forEach( ( x ) => melde( name, s, x ) );
	}
	await g.close();
}
console.log( art, fehler ? fehler + ' Fehler' : 'Kontrastmodus, Fokusrahmen, große Schrift und weite Abstände in Ordnung' );
process.exit( fehler ? 1 : 0 );
