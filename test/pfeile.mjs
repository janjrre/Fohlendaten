// Steht der Pfeil hinter einem Link immer neben dem letzten Wort? Gemessen am Bild, denn die Lage eines ::after verrät kein Browser.
// Aufruf: node test/pfeile.mjs chromium|webkit|firefox
import { createRequire } from 'node:module';
import fs from 'node:fs';
const pw = createRequire( import.meta.url )( process.env.PLAYWRIGHT || 'playwright' ), art = process.argv[ 2 ] || 'chromium';
const b = await pw[ art ].launch( process.env.CHROME && 'chromium' === art ? { executablePath: process.env.CHROME } : {} );
const s = await b.newPage( { viewport: { width: 400, height: 900 } } );
const css = fs.readFileSync( new URL( '../theme/datencheck-theme/style.css', import.meta.url ), 'utf8' );
// Die Schrift der Website, damit die Zeilen überall gleich umbrechen.
const schrift = `@font-face{font-family:Instrument;font-weight:400 700;font-stretch:75% 100%;src:url(data:font/woff2;base64,${ fs.readFileSync( new URL( '../theme/datencheck-theme/fonts/instrument-latin.woff2', import.meta.url ) ).toString( 'base64' ) })}`;
const regel = css.match( /^\.pfeil \{.*$/m )[ 0 ] + css.match( /^\.pfeil::after \{.*$/m )[ 0 ];
const texte = [ 'Alles zum Nachschlagen und Ausprobieren', 'Wo stand Gladbach, als du geboren wurdest?', 'Chancen, Form und Vergleich', 'Wie weit Gladbach sonst kam', 'Alle Spiele und die ganze Tabelle' ];
const schlecht = [];
for ( let w = 150; w <= 420; w += 6 ) {
	await s.setContent( `<style>${ schrift }*{margin:0;box-sizing:border-box}body{font:17px/1.5 Instrument;text-wrap:pretty}div{width:${ w }px}a{position:relative;color:#000;text-decoration:none}${ regel }.pfeil::after{border-color:#f00}</style>` + texte.map( t => `<div><a class="pfeil">${ t }</a></div>` ).join( '' ) );
	await s.evaluate( () => document.fonts.ready.then( () => 1 ) );
	const r = await s.evaluate( () => [ ...document.querySelectorAll( 'a' ) ].map( e => { const l = document.createRange(); l.selectNodeContents( e.firstChild ); const c = [ ...l.getClientRects() ].filter( x => x.width > 1 ), z = c.at( -1 ), k = e.getBoundingClientRect(); return [ z.right, z.top, z.bottom, k.right, k.bottom ]; } ) );
	const bild = await s.screenshot(), vorher = schlecht.length;
	const px = await s.evaluate( async d => { const i = new Image(); i.src = 'data:image/png;base64,' + d; await i.decode(); const c = document.createElement( 'canvas' ); c.width = i.width; c.height = i.height; const g = c.getContext( '2d' ); g.drawImage( i, 0, 0 ); const p = g.getImageData( 0, 0, i.width, i.height ).data, o = []; for ( let y = 0; y < i.height; y++ ) for ( let x = 0; x < i.width; x++ ) { const n = 4 * ( y * i.width + x ); if ( p[ n ] > 200 && p[ n + 1 ] < 120 ) o.push( [ x, y ] ); } return o; }, bild.toString( 'base64' ) );
	r.forEach( ( [ re, t, u, kr, ku ], i ) => { const m = px.filter( ( [ , y ] ) => y >= ( i ? r[ i - 1 ][ 4 ] : 0 ) - 0 && y < ku + 6 ); const x = m.map( a => a[ 0 ] ), y = m.map( a => a[ 1 ] ), mi = ( Math.min( ...y ) + Math.max( ...y ) ) / 2; if ( ! m.length || Math.min( ...x ) < re || Math.min( ...x ) > re + 14 || mi < t || mi > u || Math.max( ...x ) > kr + 1 ) schlecht.push( w + ':' + i ); } );
	// Das erste falsche Bild bleibt liegen, damit man sieht, was los ist.
	if ( process.env.BILDER && ! vorher && schlecht.length ) { fs.mkdirSync( process.env.BILDER, { recursive: true } ); fs.writeFileSync( `${ process.env.BILDER }/pfeile-${ art }-${ w }.png`, bild ); }
}
console.log( schlecht.length ? `FEHLER ${ art }: Pfeil verrutscht bei ${ schlecht.slice( 0, 12 ).join( ' ' ) }` : `ok     ${ art }: Pfeile stehen neben dem letzten Wort` );
await b.close();
process.exit( schlecht.length ? 1 : 0 );
