// Prüft zwei Einstellungen, die man beim Entwerfen nicht sieht: den Kontrastmodus von Windows und doppelt so große Schrift im Browser.
// node lesbarkeit.mjs [chromium|firefox]   Umgebung: BASIS, SEITEN, KEKS, PROXY, PLAYWRIGHT, CHROME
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

// Schrift und Linien müssen sich im Kontrastmodus vom Grund abheben, auch wenn eine Grafik ihre eigenen Farben behält.
const blass = () => {
	const zahlen = ( s ) => { const m = s.match( /[\d.]+/g ) || [ 0, 0, 0, 0 ]; return [ +m[ 0 ], +m[ 1 ], +m[ 2 ], m[ 3 ] === undefined ? 1 : +m[ 3 ] ]; };
	const hell = ( c ) => { const [ r, g, b ] = c.map( ( x ) => ( x /= 255, x <= .04045 ? x / 12.92 : ( ( x + .055 ) / 1.055 ) ** 2.4 ) ); return .2126 * r + .7152 * g + .0722 * b; };
	const kontrast = ( a, b ) => { const [ x, y ] = [ hell( a ), hell( b ) ].sort( ( p, q ) => q - p ); return ( x + .05 ) / ( y + .05 ); };
	const grund = ( e ) => { for ( let x = e; x; x = x.parentElement ) { const s = getComputedStyle( x ), c = zahlen( s.backgroundColor ); if ( c[ 3 ] > .95 ) return c; if ( s.backgroundImage !== 'none' ) return null; } return matchMedia( '(prefers-color-scheme: dark)' ).matches ? [ 0, 0, 0 ] : [ 255, 255, 255 ]; };
	const name = ( e ) => `${ e.parentElement.className } > ${ e.tagName.toLowerCase() }.${ e.getAttribute( 'class' ) || '' }`, raus = new Set();
	const lauf = document.createTreeWalker( document.body, NodeFilter.SHOW_TEXT );
	while ( lauf.nextNode() ) {
		const e = lauf.currentNode.parentElement, g = lauf.currentNode.data.trim() && e.checkVisibility( { visibilityProperty: true, opacityProperty: true } ) && ! e.closest( 'svg, script, style, noscript, option, .screen-reader-text, [aria-pressed="true"], :checked + *' ) && grund( e );
		if ( g && kontrast( zahlen( getComputedStyle( e ).color ), g ) < 4.5 ) raus.add( `${ name( e ) } „${ lauf.currentNode.data.trim().slice( 0, 30 ) }“` );
	}
	for ( const p of document.querySelectorAll( ':is(.raetsel__linie, .abpfiff__feld, .lage__linie) path:not(.hilfe, .ist-danach, .ist-danach *)' ) ) {
		const g = grund( p.closest( 'div' ) );
		if ( g && kontrast( zahlen( getComputedStyle( p ).stroke ), g ) < 3 ) raus.add( name( p ) + ' Linie' );
	}
	return [ ...raus ];
};
const b = await start();
for ( const colorScheme of [ 'light', 'dark' ] ) {
	const p = await auf( b, { viewport: { width: 1280, height: 900 }, forcedColors: 'active', colorScheme } );
	for ( const s of seiten ) {
		await p.goto( BASIS + s, { waitUntil: 'load' } );
		( await p.evaluate( blass ) ).forEach( ( x ) => melde( 'Kontrastmodus', colorScheme, s, x ) );
	}
}
await b.close();

// Die Schriftgröße lässt sich nur in Chromium von außen verdoppeln.
if ( art === 'chromium' ) {
	const g = await start( [ '--blink-settings=defaultFontSize=32' ] ), p = await auf( g, { viewport: { width: 390, height: 844 } } );
	for ( const s of seiten ) {
		await p.goto( BASIS + s, { waitUntil: 'load' } );
		await p.evaluate( () => document.fonts.ready );
		const mehr = await p.evaluate( () => document.scrollingElement.scrollWidth - innerWidth );
		if ( mehr > 3 ) melde( 'Schrift 200 %', s, mehr + ' px zu breit' );
	}
	await g.close();
}
console.log( art, fehler ? fehler + ' Fehler' : 'Kontrastmodus und große Schrift in Ordnung' );
process.exit( fehler ? 1 : 0 );
