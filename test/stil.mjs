// Versteht der Browser die gekürzte stil.css genauso wie style.css? Vergleicht jede Regel.
// node test/stil.mjs style.css stil.css   Umgebung: PLAYWRIGHT, CHROME
import fs from 'node:fs';
const pw = await import( process.env.PLAYWRIGHT ? process.env.PLAYWRIGHT + '/index.mjs' : 'playwright' );
const b = await pw.chromium.launch( { executablePath: process.env.CHROME || undefined } );
const p = await b.newPage();
const [ lang, kurz ] = await p.evaluate( ( texte ) => texte.map( ( t ) => {
	const e = document.head.appendChild( Object.assign( document.createElement( 'style' ), { textContent: t } ) );
	const regeln = []; const geh = ( l, vor ) => [ ...l ].forEach( ( r ) => r.cssRules?.length ? geh( r.cssRules, vor + r.cssText.split( '{' )[ 0 ] + '{ ' ) : regeln.push( vor + r.cssText ) );
	geh( e.sheet.cssRules, '' ); return regeln.map( ( r ) => r.replace( /([,:])\s+/g, '$1' ) ); // In eigenen Eigenschaften und Bedingungen gibt der Browser Leerzeichen weiter
} ), process.argv.slice( 2, 4 ).map( ( d ) => fs.readFileSync( d, 'utf8' ) ) );
await b.close();
const i = lang.findIndex( ( r, n ) => r !== kurz[ n ] );
if ( i >= 0 || lang.length !== kurz.length || lang.length < 1000 ) {
	console.log( `FEHLT  ${ lang.length } und ${ kurz.length } Regeln, erste Abweichung:\n  ${ lang[ i ] }\n  ${ kurz[ i ] }` ); process.exit( 1 );
}
console.log( `ok     Beide Stildateien bewirken dasselbe (${ lang.length } Regeln)` );
