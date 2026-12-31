// Springt beim Laden etwas? Misst auf langsamer Leitung, wie viel sich verschiebt, wenn Schriften und Skripte nachkommen.
// BASIS=http://… node test/ruhe.mjs / /saison/ …      Ohne Angabe gilt SEITEN. Erlaubt sind 0,02. Google nennt bis 0,1 gut.
import { createRequire } from 'module';
const { chromium } = createRequire( import.meta.url )( process.env.PLAYWRIGHT || 'playwright' );
const BASIS = process.env.BASIS || 'http://127.0.0.1:8080', GRENZE = +( process.env.GRENZE || .02 );
const jobs = ( process.argv.length > 2 ? process.argv.slice( 2 ) : ( process.env.SEITEN || '/' ).split( ' ' ) ).flatMap( ( s ) => [ [ s, 412, 823 ], [ s, 1366, 768 ] ] ), anzahl = jobs.length;
const b = await chromium.launch( process.env.CHROME ? { executablePath: process.env.CHROME } : {} );
let fehler = 0;
await Promise.all( Array.from( { length: +( process.env.ARBEITER || 2 ) }, async () => {
	while ( jobs.length ) {
		const [ s, width, height ] = jobs.shift(), p = await b.newPage( { viewport: { width, height } } ), c = await p.context().newCDPSession( p );
		await c.send( 'Network.enable' );
		await c.send( 'Network.emulateNetworkConditions', { offline: false, latency: 150, downloadThroughput: 200000, uploadThroughput: 90000 } );
		await p.addInitScript( () => {
			window.ruck = [];
			new PerformanceObserver( ( l ) => l.getEntries().forEach( ( e ) => window.ruck.push( [ e.value, e.sources.slice( 0, 3 ).map( ( q ) => `${ q.node?.nodeName }.${ q.node?.className ?? '' } ${ Math.round( q.previousRect.y ) } → ${ Math.round( q.currentRect.y ) }, Höhe ${ Math.round( q.previousRect.height ) } → ${ Math.round( q.currentRect.height ) }` ) ] ) ) ).observe( { type: 'layout-shift', buffered: true } );
		} );
		await p.goto( BASIS + s, { waitUntil: 'load' } );
		await p.waitForTimeout( 800 );
		const ruck = await p.evaluate( () => window.ruck ), summe = ruck.reduce( ( n, r ) => n + r[ 0 ], 0 );
		if ( summe > GRENZE ) {
			fehler++;
			console.log( `FEHLER ${ s } ${ width }: verschiebt sich um ${ summe.toFixed( 3 ) }` );
			ruck.filter( ( r ) => r[ 0 ] > .005 ).forEach( ( r ) => console.log( '   ' + r[ 1 ].join( '\n   ' ) ) );
		}
		await p.close();
	}
} ) );
await b.close();
console.log( `${ anzahl } Ansichten geladen, ${ fehler } mit Sprüngen` );
process.exit( fehler ? 1 : 0 );
