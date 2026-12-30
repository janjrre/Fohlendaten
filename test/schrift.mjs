/**
 * Große Schrift und weite Abstände: Läuft auf dem Handy etwas über den Rand, oder wird Text abgeschnitten?
 *
 * Zwei Runden je Seite: Schrift auf 150 % und die Abstände aus WCAG 1.4.12 (Zeilen 1,5, Zeichen .12em, Wörter .16em, Absätze 2em).
 *
 *   BASIS=http://127.0.0.1:8201 node test/schrift.mjs / /saison/ /pokal/
 */
import { createRequire } from 'node:module';

const { chromium } = createRequire( import.meta.url )( process.env.PLAYWRIGHT || 'playwright' );
const basis = process.env.BASIS || 'http://127.0.0.1:8099', breite = +( process.env.BREITE || 390 );
const runden = {
	'Schrift 150 %': 'html{font-size:150%!important}',
	'weite Abstände': '*{line-height:1.5!important;letter-spacing:.12em!important;word-spacing:.16em!important}p{margin-bottom:2em!important}',
};
const b = await chromium.launch( process.env.CHROME ? { executablePath: process.env.CHROME } : {} );
const p = await b.newPage( { viewport: { width: breite, height: 844 } } );
let ansichten = 0, funde = 0;

for ( const pfad of process.argv.slice( 2 ) ) {
	for ( const [ name, css ] of Object.entries( runden ) ) {
		await p.goto( basis + pfad );
		await p.addStyleTag( { content: css } );
		await p.evaluate( () => document.fonts.ready );
		await p.waitForTimeout( 200 );
		const liste = await p.evaluate( () => {
			const aus = [], text = ( e ) => e.textContent.trim().replace( /\s+/g, ' ' ).slice( 0, 40 );
			const klemmt = ( e ) => { for ( e = e.parentElement; e && e !== document.body; e = e.parentElement ) if ( getComputedStyle( e ).overflowX !== 'visible' ) return true; };
			if ( document.documentElement.scrollWidth > innerWidth + 1 ) {
				const wer = [ ...document.querySelectorAll( 'body *' ) ].filter( ( e ) => e.checkVisibility() && e.getBoundingClientRect().right > innerWidth + 1 && ! klemmt( e ) );
				aus.push( `${ document.documentElement.scrollWidth - innerWidth } px zu breit: ` + wer.slice( 0, 3 ).map( ( e ) => `${ e.tagName } „${ text( e ) }“` ).join( ', ' ) );
			}
			/* Unsichtbares für Screenreader und Bilder aus Kästchen dürfen abgeschnitten sein. */
			for ( const e of document.querySelectorAll( 'main *, footer *' ) ) {
				const s = getComputedStyle( e );
				if ( s.overflowX !== 'hidden' || s.visibility === 'hidden' || ! e.checkVisibility() || e.clientWidth < 3 || e.closest( '.screen-reader-text, .dcw-diagramm, .feld, svg, select' ) || ! e.textContent.trim() ) continue;
				if ( e.scrollWidth > e.clientWidth + 3 ) aus.push( `abgeschnitten: ${ e.tagName }.${ e.className } „${ text( e ) }“` );
			}
			return aus.slice( 0, 5 );
		} );
		ansichten++;
		if ( liste.length ) {
			funde++;
			console.log( `${ pfad }, ${ name }\n   ${ liste.join( '\n   ' ) }` );
		}
	}
}
await b.close();
console.log( `${ ansichten } Ansichten geprüft, ${ funde } mit Auffälligkeiten` );
process.exitCode = funde ? 1 : 0;
