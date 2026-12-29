// Öffnet die Website in Safari auf simulierten iPhones und iPads, scrollt durch und prüft Überläufe.
import { execFileSync, spawn } from 'node:child_process';
import fs from 'node:fs';
const BASIS = process.env.BASIS || 'http://127.0.0.1:8099', BILDER = process.env.BILDER || 'bilder';
fs.mkdirSync( BILDER, { recursive: true } );
const sim = ( ...a ) => execFileSync( 'xcrun', [ 'simctl', ...a ], { encoding: 'utf8' } );
const warte = ms => new Promise( r => setTimeout( r, ms ) );
const geraete = Object.values( JSON.parse( sim( 'list', 'devices', 'available', '-j' ) ).devices ).flat();
const nimm = muster => geraete.filter( g => muster.test( g.name ) ).pop();
const wahl = [ /^iPhone \d+ Pro Max$/, /^iPhone \d+$/, /^iPhone (SE|\d+e)/, /^iPad mini/, /^iPad Pro/ ].map( nimm ).filter( Boolean );
console.log( 'Geräte:', wahl.map( g => g.name ).join( ', ' ) );
const seiten = [ '/', '/zweikaempfe/', '/kull-1971/', '/saison/', '/category/kull/' ];
const treiber = spawn( 'safaridriver', [ '-p', '4723' ], { stdio: 'inherit' } );
await warte( 1500 );
const rufe = async ( weg, daten, art = 'POST' ) => {
	const r = await fetch( 'http://127.0.0.1:4723' + weg, { method: art, headers: { 'content-type': 'application/json' }, body: daten ? JSON.stringify( daten ) : undefined } );
	const j = await r.json();
	if ( j.value?.error ) throw new Error( j.value.error + ': ' + j.value.message );
	return j.value;
};
let fehler = 0;
for ( const g of wahl ) {
	const name = g.name.replace( /\W+/g, '-' );
	try {
		try { sim( 'boot', g.udid ); } catch {}
		sim( 'bootstatus', g.udid, '-b' );
		await warte( 8000 );
		const s = await rufe( '/session', { capabilities: { alwaysMatch: { browserName: 'Safari', platformName: 'iOS', 'safari:useSimulator': true, 'safari:deviceUDID': g.udid } } } );
		const js = ( script, args = [] ) => rufe( `/session/${ s.sessionId }/execute/sync`, { script, args } );
		for ( const seite of seiten ) {
			await rufe( `/session/${ s.sessionId }/url`, { url: BASIS + seite } );
			await warte( 2500 );
			const [ b, breit, hoch, schirm ] = await js( 'const d=document.documentElement;return [d.clientWidth,d.scrollWidth,d.scrollHeight,innerHeight]' );
			if ( breit > b + 1 ) { fehler++; console.log( g.name, seite, 'ist breiter als der Bildschirm:', breit, 'statt', b ); }
			const kurz = seite.replace( /\W+/g, '-' ).replace( /^-|-$/g, '' ) || 'start';
			for ( let i = 0; i < 4 && i * schirm * .9 < hoch; i++ ) {
				await js( 'scrollTo(0,arguments[0])', [ i * schirm * .9 ] );
				await warte( 900 );
				sim( 'io', g.udid, 'screenshot', '--type=jpeg', `${ BILDER }/${ name }-${ kurz }-${ i + 1 }.jpg` );
			}
			console.log( g.name, seite, b + ' breit', 'in Ordnung' );
		}
		await rufe( `/session/${ s.sessionId }`, null, 'DELETE' );
	} catch ( e ) {
		fehler++;
		console.log( g.name, 'Abbruch:', e.message );
	}
	try { sim( 'shutdown', g.udid ); } catch {}
}
treiber.kill();
process.exit( fehler ? 1 : 0 );
