// Öffnet die Website in Safari auf simulierten iPhones und iPads, scrollt durch und prüft Überläufe.
// Die Seite misst sich selbst (test/mu/messen.php), der Simulator öffnet nur Adressen und macht Bilder.
import { execFileSync } from 'node:child_process';
import fs from 'node:fs';
const BASIS = process.env.BASIS || 'http://127.0.0.1:8099', BILDER = process.env.BILDER || 'bilder', WEBSITE = process.env.WEBSITE;
const protokoll = WEBSITE + '/wp-content/messwerte.log';
fs.mkdirSync( BILDER, { recursive: true } );
const sim = ( ...a ) => execFileSync( 'xcrun', [ 'simctl', ...a ], { encoding: 'utf8', timeout: 240000 } );
const warte = ms => new Promise( r => setTimeout( r, ms ) );
// Manchmal liefert der Simulator für einen Moment kein Bild. Dann hilft es, kurz zu warten.
const knipse = async ( g, bild, rest = 4 ) => {
	try { sim( 'io', g.udid, 'screenshot', '--type=jpeg', bild ); } catch ( e ) {
		if ( ! rest ) throw e;
		await warte( 5000 ); await knipse( g, bild, rest - 1 );
	}
};
const werte = () => fs.existsSync( protokoll ) ? fs.readFileSync( protokoll, 'utf8' ).trim().split( '\n' ).filter( Boolean ).map( z => JSON.parse( z ) ) : [];
const geraete = Object.values( JSON.parse( sim( 'list', 'devices', 'available', '-j' ) ).devices ).flat();
const nimm = muster => geraete.filter( g => muster.test( g.name ) ).pop();
const alle = [ /^iPhone \d+ Pro Max$/, /^iPhone \d+$/, /^iPhone (SE|\d+e)/, /^iPad mini/, /^iPad Pro/ ].map( nimm ).filter( Boolean );
// NAME wählt ein selbst angelegtes Gerät, zum Beispiel ein iPhone mit älterem iOS.
const wahl = process.env.NAME ? geraete.filter( g => g.name === process.env.NAME ) : process.env.GERAET ? [ alle[ +process.env.GERAET ] ].filter( Boolean ) : alle;
console.log( 'Geräte:', wahl.map( g => g.name ).join( ', ' ) );
const [ teil, teile ] = ( process.env.TEIL || '1/1' ).split( '/' ).map( Number );
// Alle Seiten der Website. Dazu das offene Menü und Seiten mit aufgeklappten Listen, denn dort verstecken sich Fehler gern.
const seiten = [ ...( process.env.SEITEN || '/' ).split( ' ' ).filter( Boolean ).map( s => [ s ] ), [ '/', 'menue', '.menue' ], ...[ '/duelle/bayern/', '/pokal/', '/deine-elf/', '/prognose/', '/spielzeiten/1974-75/', '/zweikaempfe/' ].map( s => [ s, 'auf', 'main details' ] ) ]
	// TEIL=1/2 nimmt nur jede zweite Seite.
	.filter( ( s, i ) => i % teile === teil - 1 );
const HOCH = +process.env.HOCH || 13;
let fehler = 0, still = 0, bilder = 0, breit = 603;

async function finde( lauf, sekunden ) {
	for ( let i = 0; i < sekunden * 5; i++ ) {
		await warte( 200 );
		const w = werte().find( x => x.lauf === lauf );
		if ( w ) return w;
	}
	return null;
}

async function oeffne( g, weg, lauf, versuche = 3 ) {
	for ( let versuch = 0; versuch < versuche; versuch++ ) {
		try { sim( 'openurl', g.udid, BASIS + weg ); } catch ( e ) { console.log( 'openurl:', e.message.split( '\n' )[ 0 ] ); }
		const w = await finde( lauf, 20 );
		if ( w ) return w;
	}
	return null;
}

for ( const g of wahl ) {
	const name = g.name.replace( /\W+/g, '-' );
	try { sim( 'boot', g.udid ); } catch {}
	try { sim( 'bootstatus', g.udid, '-b' ); } catch ( e ) { console.log( g.name, 'startet nicht:', e.message ); fehler++; continue; }
	await warte( 10000 );
	// Safari braucht beim ersten Mal manchmal Minuten. Erst danach zählt es.
	await oeffne( g, `/?mess=0&lauf=warm-${ name }`, `warm-${ name }-1`, 12 );
	for ( const [ seite, zusatz, auf ] of seiten ) {
		const lauf = `${ name }-${ [ seite.replace( /\W+/g, '-' ).replace( /^-|-$/g, '' ) || 'start', zusatz ].filter( Boolean ).join( '-' ) }`;
		const weg = seite + ( seite.includes( '?' ) ? '&' : '?' ) + new URLSearchParams( { mess: 'menue' === zusatz ? 0 : HOCH, lauf, ...( auf && { auf } ) } );
		let w = await oeffne( g, weg, lauf + '-1' );
		for ( let i = 1; ; i++ ) {
			const bild = `${ BILDER }/${ lauf }-${ String( i ).padStart( 2, '0' ) }.jpg`;
			await knipse( g, bild );
			bilder++;
			// Der Simulator hängt manchmal mitten in einer Seite. Das ist kein Fehler der Website, erst wenn es sich häuft.
			if ( ! w ) { still++; console.log( g.name, seite, 'Bild', i, 'keine Antwort der Seite' ); break; }
			breit = Math.round( w.breit * 1.5 );
			const zu = w.inhalt > w.breit + 1;
			if ( 1 === i || zu ) {
				if ( zu || ! w.schrift ) fehler++;
				console.log( g.name, seite, zusatz || '', w.breit + ' breit,', zu ? `Inhalt ${ w.inhalt }: ${ w.zuBreit.join( ' ' ) }` : 'kein Überlauf,', w.schrift ? 'Schrift geladen' : 'SCHRIFT FEHLT' );
			}
			fs.writeFileSync( WEBSITE + '/wp-content/weiter.txt', `${ lauf }-${ i }` );
			if ( w.letztes ) break;
			w = await finde( `${ lauf }-${ i + 1 }`, 45 );
		}
	}
	try { sim( 'shutdown', g.udid ); } catch {}
}
console.log( bilder, 'Bilder' );
// Anderthalb Bildpunkte je Pixel reichen zum Durchsehen und laden viel schneller.
try { execFileSync( 'sh', [ '-c', `sips --resampleWidth ${ breit } "$1"/*.jpg > /dev/null`, 'sh', BILDER ] ); } catch ( e ) { console.log( 'Verkleinern:', e.message.split( '\n' )[ 0 ] ); }
process.exit( fehler || still > 3 ? 1 : 0 );
