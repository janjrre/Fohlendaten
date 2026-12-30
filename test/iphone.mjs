// Öffnet die Website in Safari auf simulierten iPhones und iPads, scrollt durch und prüft Überläufe.
// Die Seite misst sich selbst (test/mu/messen.php), der Simulator öffnet nur Adressen und macht Bilder.
import { execFileSync } from 'node:child_process';
import fs from 'node:fs';
const BASIS = process.env.BASIS || 'http://127.0.0.1:8099', BILDER = process.env.BILDER || 'bilder', WEBSITE = process.env.WEBSITE;
const protokoll = WEBSITE + '/wp-content/messwerte.log';
fs.mkdirSync( BILDER, { recursive: true } );
const sim = ( ...a ) => execFileSync( 'xcrun', [ 'simctl', ...a ], { encoding: 'utf8', timeout: 240000 } );
const warte = ms => new Promise( r => setTimeout( r, ms ) );
const werte = () => fs.existsSync( protokoll ) ? fs.readFileSync( protokoll, 'utf8' ).trim().split( '\n' ).filter( Boolean ).map( z => JSON.parse( z ) ) : [];
const geraete = Object.values( JSON.parse( sim( 'list', 'devices', 'available', '-j' ) ).devices ).flat();
const nimm = muster => geraete.filter( g => muster.test( g.name ) ).pop();
const alle = [ /^iPhone \d+ Pro Max$/, /^iPhone \d+$/, /^iPhone (SE|\d+e)/, /^iPad mini/, /^iPad Pro/ ].map( nimm ).filter( Boolean );
const wahl = process.env.GERAET ? [ alle[ +process.env.GERAET ] ].filter( Boolean ) : alle;
console.log( 'Geräte:', wahl.map( g => g.name ).join( ', ' ) );
const seiten = [ '/', '/zweikaempfe/', '/kull-1971/', '/saison/', '/rettungsrechner/', '/quiz/', '/category/kull/', '/spielzeiten/', '/spielzeiten/1970-71/', '/trainer/', '/raetsel/', '/duelle/', '/duelle/bayern/', '/stoebern/', '/deine-elf/', '/pokal/', '/abpfiff/', '/prognose/', '/spieltag/', '/spielzeiten/1974-75/' ];
let fehler = 0;

async function oeffne( g, weg, lauf, versuche = 3 ) {
	for ( let versuch = 0; versuch < versuche; versuch++ ) {
		try { sim( 'openurl', g.udid, BASIS + weg ); } catch ( e ) { console.log( 'openurl:', e.message.split( '\n' )[ 0 ] ); }
		for ( let i = 0; i < 40; i++ ) {
			await warte( 500 );
			const w = werte().find( x => x.lauf === lauf );
			if ( w ) return w;
		}
	}
	return null;
}

for ( const g of wahl ) {
	const name = g.name.replace( /\W+/g, '-' );
	try { sim( 'boot', g.udid ); } catch {}
	try { sim( 'bootstatus', g.udid, '-b' ); } catch ( e ) { console.log( g.name, 'startet nicht:', e.message ); fehler++; continue; }
	await warte( 10000 );
	// Safari braucht beim ersten Mal manchmal Minuten. Erst danach zählt es.
	await oeffne( g, `/?mess=0&lauf=warm-${ name }`, `warm-${ name }`, 12 );
	for ( const seite of seiten ) {
		const kurz = seite.replace( /\W+/g, '-' ).replace( /^-|-$/g, '' ) || 'start';
		for ( let i = 0; i < 4; i++ ) {
			const lauf = `${ name }-${ kurz }-${ i + 1 }`;
			const w = await oeffne( g, `${ seite }?mess=${ i }&lauf=${ lauf }`, lauf );
			await warte( 700 );
			sim( 'io', g.udid, 'screenshot', '--type=jpeg', `${ BILDER }/${ lauf }.jpg` );
			if ( ! w ) { fehler++; console.log( g.name, seite, 'Bild', i + 1, 'keine Antwort der Seite' ); break; }
			if ( i === 0 ) {
				const zu = w.inhalt > w.breit + 1;
				if ( zu || ! w.schrift ) fehler++;
				console.log( g.name, seite, w.breit + ' breit,', zu ? `Inhalt ${ w.inhalt }: ${ w.zuBreit.join( ' ' ) }` : 'kein Überlauf,', w.schrift ? 'Schrift geladen' : 'SCHRIFT FEHLT' );
			}
			if ( ( i + 1 ) * w.schirm * .9 > w.hoch ) break;
		}
	}
	try { sim( 'shutdown', g.udid ); } catch {}
}
process.exit( fehler ? 1 : 0 );
