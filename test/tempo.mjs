// Misst mit Lighthouse, wie schnell die Seiten auf einem mittleren Handy mit langsamem Netz laden, und hält feste Grenzen ein.
// Aufruf: BASIS=http://127.0.0.1:8099 node test/tempo.mjs [Seiten…]
// Umgebung: LIGHTHOUSE (Pfad zu cli/index.js), CHROME (Programm), LAEUFE (je Seite, es zählt der mittlere), BERICHT (Ordner für die ganzen Berichte)
// Der kleine PHP-Server packt nichts. Davor steht deshalb ein Vermittler, der wie der echte Server mit gzip liefert, sonst wären alle Zeiten zu schlecht.
import http from 'node:http';
import zlib from 'node:zlib';
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import { execFile } from 'node:child_process';
import { createRequire } from 'node:module';
const laden = createRequire( import.meta.url );
const BASIS = process.env.BASIS || 'http://127.0.0.1:8099', PORT = +process.env.PORT || 8097, HIER = `http://127.0.0.1:${ PORT }`;
const LIGHTHOUSE = process.env.LIGHTHOUSE || path.join( path.dirname( laden.resolve( 'lighthouse/package.json' ) ), 'cli/index.js' );
const LAEUFE = +process.env.LAEUFE || 3, BERICHT = process.env.BERICHT || '';
const seiten = process.argv.length > 2 ? process.argv.slice( 2 ) : [ '/', '/zweikaempfe/', '/kull-1971/', '/saison/', '/saison/2010-11/gladbach-koeln/', '/gladbacher/', '/gladbacher/lothar-matthaeus/', '/pokal/', '/spieler/' ];
// Gewicht in KB und Zahl der Dateien ändern sich nur mit dem Code. Zeiten schwanken auf fremden Rechnern, dort ist deshalb mehr Luft.
const GRENZEN = { kb: 700, dateien: 45, lcp: 2800, tbt: 400, cls: .05, tempo: .8, zugang: 1, technik: .95 };
const EIGENE = {
	// Viele kleine Porträts.
	'/gladbacher/': { kb: 1000, dateien: 90 },
	// Hier ist das große Porträt das größte Bild der Seite.
	'/gladbacher/lothar-matthaeus/': { lcp: 3300 },
};

const server = http.createServer( ( anfrage, antwort ) => {
	const { host, connection, 'accept-encoding': packen, ...kopf } = anfrage.headers;
	const hin = http.request( BASIS + anfrage.url, { method: anfrage.method, headers: { ...kopf, host: new URL( BASIS ).host } }, ( da ) => {
		const teile = [];
		da.on( 'data', t => teile.push( t ) ).on( 'end', () => {
			let inhalt = Buffer.concat( teile );
			const k = { ...da.headers };
			delete k[ 'transfer-encoding' ];
			delete k[ 'content-length' ];
			if ( k.location ) k.location = k.location.replaceAll( BASIS, HIER );
			// So steht es auch auf dem Server: Dateien mit Versionsnummer bleiben ein Jahr liegen.
			if ( anfrage.url.includes( '?ver=' ) || anfrage.url.startsWith( '/wp-content/' ) ) k[ 'cache-control' ] = 'public, max-age=31536000';
			if ( /text|javascript|json|svg|xml/.test( k[ 'content-type' ] || '' ) ) {
				inhalt = Buffer.from( inhalt.toString( 'utf8' ).replaceAll( BASIS, HIER ).replaceAll( BASIS.replaceAll( '/', '\\/' ), HIER.replaceAll( '/', '\\/' ) ) );
				if ( /gzip/.test( packen || '' ) ) {
					inhalt = zlib.gzipSync( inhalt );
					k[ 'content-encoding' ] = 'gzip';
				}
			}
			antwort.writeHead( da.statusCode, k ).end( inhalt );
		} );
	} );
	hin.on( 'error', () => antwort.writeHead( 502 ).end() );
	anfrage.pipe( hin );
} );
await new Promise( gut => server.listen( PORT, '127.0.0.1', gut ) );

const messen = ( seite, nr ) => new Promise( ( gut, schlecht ) => {
	const ziel = path.join( BERICHT || os.tmpdir(), `tempo-${ seite.replace( /\W+/g, '-' ).replace( /^-|-$/g, '' ) || 'start' }-${ nr }.json` );
	execFile( process.execPath, [ LIGHTHOUSE, HIER + seite, '--quiet', '--chrome-flags=--headless=new --no-sandbox', '--only-categories=performance,accessibility,best-practices', '--output=json', '--output-path=' + ziel ],
		{ env: { ...process.env, ...( process.env.CHROME && { CHROME_PATH: process.env.CHROME } ) }, maxBuffer: 1e8, timeout: 120000 },
		( e ) => e ? schlecht( e ) : gut( JSON.parse( fs.readFileSync( ziel, 'utf8' ) ) ) );
} );
if ( BERICHT ) fs.mkdirSync( BERICHT, { recursive: true } );

// Der erste Aufruf baut in WordPress Zwischenspeicher auf und zählt nicht.
for ( const s of seiten ) await ( await fetch( HIER + s ) ).arrayBuffer();
let fehler = 0;
const zeilen = [];
for ( const s of seiten ) {
	const laeufe = [];
	for ( let i = 1; i <= LAEUFE; i++ ) laeufe.push( await messen( s, i ).catch( e => ( console.log( `Lauf ${ i } von ${ s } scheitert: ${ e.message.split( '\n' )[ 0 ] }` ), null ) ) );
	const gut = laeufe.filter( l => l && l.categories.performance.score !== null ).sort( ( a, b ) => a.categories.performance.score - b.categories.performance.score );
	if ( ! gut.length ) { fehler++; zeilen.push( `FEHLER ${ s }: keine Messung` ); continue; }
	const l = gut[ Math.floor( gut.length / 2 ) ], a = l.audits, k = l.categories;
	const w = {
		tempo: k.performance.score, zugang: k.accessibility.score, technik: k[ 'best-practices' ].score,
		lcp: Math.round( a[ 'largest-contentful-paint' ].numericValue ), tbt: Math.round( a[ 'total-blocking-time' ].numericValue ), cls: a[ 'cumulative-layout-shift' ].numericValue,
		kb: Math.round( a[ 'total-byte-weight' ].numericValue / 1024 ), dateien: a[ 'network-requests' ].details.items.filter( x => ! x.url.startsWith( 'data:' ) ).length,
	};
	const g = { ...GRENZEN, ...EIGENE[ s ] };
	const zu = Object.keys( g ).filter( n => [ 'tempo', 'zugang', 'technik' ].includes( n ) ? w[ n ] < g[ n ] : w[ n ] > g[ n ] );
	fehler += zu.length;
	zeilen.push( `${ zu.length ? 'FEHLER' : 'ok    ' } ${ s }  Tempo ${ Math.round( w.tempo * 100 ) }, Zugang ${ Math.round( w.zugang * 100 ) }, Technik ${ Math.round( w.technik * 100 ) } | größtes Bild ${ ( w.lcp / 1000 ).toFixed( 1 ) } s, blockiert ${ w.tbt } ms, Sprünge ${ w.cls.toFixed( 3 ) } | ${ w.kb } KB in ${ w.dateien } Dateien${ zu.length ? ' | über der Grenze: ' + zu.map( n => `${ n } (${ g[ n ] })` ).join( ', ' ) : '' }` );
	if ( zu.length ) for ( const x of Object.values( a ) ) if ( x.score !== null && x.score < .9 && x.scoreDisplayMode !== 'informative' && x.displayValue ) zeilen.push( `          ${ x.id }: ${ x.displayValue }` );
	console.log( zeilen.splice( 0 ).join( '\n' ) );
}
if ( zeilen.length ) console.log( zeilen.join( '\n' ) );
server.close();
process.exit( fehler ? 1 : 0 );
