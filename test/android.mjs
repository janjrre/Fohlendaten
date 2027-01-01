// Öffnet die Website in Chrome auf dem Android-Emulator, scrollt durch und prüft Überläufe.
import { execFileSync } from 'node:child_process';
import { createRequire } from 'node:module';
import fs from 'node:fs';
const pw = createRequire( import.meta.url )( 'playwright' );
const BASIS = process.env.BASIS || 'http://127.0.0.1:8099', BILDER = process.env.BILDER || 'bilder';
fs.mkdirSync( BILDER, { recursive: true } );
const warte = ms => new Promise( r => setTimeout( r, ms ) );
// Kurz nach dem Start reißt die Verbindung zum Emulator manchmal ab („closed“, „device offline“). Nur dann noch einmal, alles andere ist ein echter Fehler.
const adb = ( ...a ) => {
	for ( let n = 1; ; n++ ) {
		try {
			return execFileSync( 'adb', a, { encoding: 'utf8', timeout: 90000 } );
		} catch ( f ) {
			if ( n > 5 || ! /closed|offline|no devices|device .*not found|cannot connect|protocol fault/i.test( String( f.stderr ) ) ) { throw f; }
			console.log( `Emulator nicht erreichbar (${ String( f.stderr ).trim() }), Versuch ${ n + 1 } von 6` );
			execFileSync( 'sleep', [ String( 3 * n ) ] );
		}
	}
};
const bild = n => fs.writeFileSync( `${ BILDER }/android-${ n }.png`, execFileSync( 'adb', [ 'exec-out', 'screencap', '-p' ], { maxBuffer: 5e7 } ) );
adb( 'root' );
await warte( 3000 );
adb( 'wait-for-device' );
adb( 'reverse', 'tcp:8099', 'tcp:8099' );
adb( 'shell', 'echo "chrome --disable-fre --no-default-browser-check --no-first-run --disable-notifications --disable-features=Translate,TranslateUI --remote-allow-origins=*" > /data/local/tmp/chrome-command-line' );
adb( 'shell', 'chmod 644 /data/local/tmp/chrome-command-line' );
adb( 'shell', 'am set-debug-app --persistent com.android.chrome' );
adb( 'shell', 'pm grant com.android.chrome android.permission.POST_NOTIFICATIONS || true' );
const oeffne = async () => {
	adb( 'shell', `am start -n com.android.chrome/com.google.android.apps.chrome.Main -d ${ BASIS }/` );
	adb( 'forward', 'tcp:9222', 'localabstract:chrome_devtools_remote' );
	// Chrome braucht im Emulator mal 10, mal 40 Sekunden. Deshalb nachfragen statt fest warten.
	let chrome = '';
	for ( let i = 0; i < 30 && ! chrome; i++ ) {
		await warte( i ? 4000 : 15000 );
		chrome = await fetch( 'http://127.0.0.1:9222/json/version', { signal: AbortSignal.timeout( 5000 ) } ).then( a => a.json() ).then( a => a.Browser ).catch( () => '' );
	}
	if ( ! chrome ) { bild( 'chrome-antwortet-nicht' ); throw new Error( 'Chrome antwortet im Emulator auch nach zwei Minuten nicht' ); }
	console.log( chrome );
	return ( await pw.chromium.connectOverCDP( 'http://127.0.0.1:9222' ) ).contexts()[ 0 ].pages()[ 0 ];
};
let p = await oeffne(), neustarts = 0;
bild( '0-erster-start' );
let fehler = 0;
for ( const quer of [ false, true ] ) {
	adb( 'shell', 'settings put system accelerometer_rotation 0' );
	adb( 'shell', 'settings put system user_rotation ' + ( quer ? 1 : 0 ) );
	await warte( 2500 );
	const schau = async ( seite ) => {
		await p.goto( BASIS + seite, { waitUntil: 'load' } );
		await warte( 1500 );
		const [ b, breit, hoch, schirm ] = await p.evaluate( () => [ document.documentElement.clientWidth, document.documentElement.scrollWidth, document.documentElement.scrollHeight, innerHeight ] );
		if ( breit > b + 1 ) { fehler++; console.log( seite, 'ist breiter als der Bildschirm:', breit, 'statt', b ); }
		const kurz = seite.replace( /\W+/g, '-' ).replace( /^-|-$/g, '' ) || 'start';
		for ( let i = 0; i < ( quer ? 2 : 4 ) && i * schirm * .9 < hoch; i++ ) {
			await p.evaluate( y => scrollTo( 0, y ), i * schirm * .9 );
			await warte( 700 );
			bild( `${ quer ? 'quer' : 'hoch' }-${ kurz }-${ i + 1 }` );
		}
		console.log( quer ? 'quer' : 'hoch', seite, b + ' breit', 'in Ordnung' );
	};
	for ( const seite of [ '/', '/zweikaempfe/', '/kull-1971/', '/saison/', '/rettungsrechner/', '/raetsel/', '/quiz/', '/category/kull/' ] ) {
		// Das alte Chrome im Emulator stürzt manchmal ab. Dann startet es einmal neu und die Seite ist noch mal dran.
		await schau( seite ).catch( async ( e ) => {
			if ( ! /closed|crash/i.test( e.message ) || ++neustarts > 2 ) throw e;
			console.log( 'Chrome neu gestartet bei', seite );
			adb( 'shell', 'am force-stop com.android.chrome' );
			p = await oeffne();
			await schau( seite );
		} );
	}
}
process.exit( fehler ? 1 : 0 );
