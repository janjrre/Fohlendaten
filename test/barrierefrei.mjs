// Prüft alle Seiten mit axe-core: node barrierefrei.mjs [chromium|webkit|firefox]
import { createRequire } from 'node:module';
import fs from 'node:fs';
const laden = createRequire( import.meta.url );
const pw = laden( process.env.PLAYWRIGHT || 'playwright' ), axe = fs.readFileSync( process.env.AXE || laden.resolve( 'axe-core/axe.min.js' ), 'utf8' );
const art = process.argv[ 2 ] || 'chromium', BASIS = process.env.BASIS || 'http://127.0.0.1:8099';
const browser = await pw[ art ].launch( art === 'chromium' ? { executablePath: process.env.CHROME || undefined, args: [ '--no-sandbox' ], proxy: process.env.PROXY ? { server: process.env.PROXY } : undefined } : {} );
let fehler = 0;
for ( const [ b, h ] of [ [ 390, 844 ], [ 1440, 900 ] ] ) {
	const ctx = await browser.newContext( { viewport: { width: b, height: h }, reducedMotion: 'reduce' } );
	if ( process.env.KEKS ) await ctx.addCookies( [ { name: process.env.KEKS.split( '=' )[ 0 ], value: process.env.KEKS.split( '=' ).slice( 1 ).join( '=' ), url: BASIS } ] );
	const p = await ctx.newPage();
	for ( const s of ( process.env.SEITEN || '/' ).split( ' ' ) ) {
		await p.goto( BASIS + s );
		await p.evaluate( axe );
		const r = await p.evaluate( () => axe.run( { runOnly: [ 'wcag2a', 'wcag2aa', 'wcag21aa', 'wcag22aa', 'best-practice' ] } ) );
		for ( const v of r.violations ) {
			fehler++;
			console.log( art, b, s, v.id, v.impact, v.nodes.slice( 0, 3 ).map( n => '\n   ' + n.html.slice( 0, 160 ) + '\n   ' + ( n.any[ 0 ] || n.all[ 0 ] || n.none[ 0 ] || {} ).message ).join( '' ) );
		}
		// Blendet das Handy den Anfang eines Links aus, wird nur noch der Rest vorgelesen, zum Beispiel „, Platz 13“.
		for ( const [ n ] of ( await p.locator( 'body' ).ariaSnapshot() ).matchAll( /(link|button) "[,.;:)][^"]*"/g ) ) {
			fehler++;
			console.log( art, b, s, 'Name ohne Anfang:', n );
		}
	}
}
await browser.close();
console.log( art, fehler ? fehler + ' Verstöße' : 'keine Verstöße' );
process.exit( fehler ? 1 : 0 );
