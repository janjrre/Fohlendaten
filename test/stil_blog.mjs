// Sieht jede Seite des Blogs mit der kleinen stil-blog.css genauso aus wie mit der ganzen stil.css? Vergleicht jede Eigenschaft jedes Elements.
// Mit TEIL=blatt dasselbe für stil-blatt.css, also für einzelne Gladbacher, Spiele, Spielzeiten, Trainer, Gegner und Schiedsrichter.
// node test/stil_blog.mjs ORDNER Pfade…   ORDNER enthält stil.css, stil-blog.css, stil-blatt.css und stil-seiten.json aus werkzeuge/stil.py. Umgebung: BASIS, TEIL, PLAYWRIGHT, CHROME, BREITEN
import fs from 'node:fs';
const pw = await import( process.env.PLAYWRIGHT ? process.env.PLAYWRIGHT + '/index.mjs' : 'playwright' );
const [ , , ordner, ...pfade ] = process.argv, BASIS = process.env.BASIS || 'http://127.0.0.1:8099', TEIL = process.env.TEIL || 'blog', NAME = `stil-${ TEIL }.css`;
const datei = ( n ) => fs.readFileSync( `${ ordner }/${ n }`, 'utf8' ), ganz = datei( 'stil.css' ), blog = datei( NAME ), seiten = JSON.parse( datei( 'stil-seiten.json' ) )[ TEIL ];
const b = await pw.chromium.launch( { executablePath: process.env.CHROME || undefined } );
let schlecht = 0, zahl = 0;
const fehlt = ( t ) => { schlecht++; console.log( 'FEHLT  ' + t ); };
// block-size und inline-size sagen dasselbe wie height und width, deshalb bleiben die logischen Namen weg.
const messen = () => { const aus = []; for ( const e of document.querySelectorAll( '*' ) ) if ( ! e.closest( 'head' ) ) for ( const teil of [ '', '::before', '::after', '::marker' ] ) { const s = getComputedStyle( e, teil ); if ( teil && '::marker' !== teil && [ 'none', 'normal' ].includes( s.content ) ) continue; let t = ''; for ( let i = 0; i < s.length; i++ ) if ( ! /(^|-)(block|inline)(-|$)/.test( s[ i ] ) ) t += s[ i ] + ':' + s.getPropertyValue( s[ i ] ) + ';'; aus.push( [ e.tagName.toLowerCase() + '.' + e.getAttribute( 'class' ) + teil, t ] ); } return aus; };
const schriften = new Map(); // Nach jedem Wechsel lädt der Browser die Schriften neu, das soll nicht über den Server gehen.
for ( const pfad of pfade ) {
	const p = await b.newPage();
	await p.route( /\/fonts\/.*woff2/, async ( r ) => { const u = r.request().url(); if ( ! schriften.has( u ) ) schriften.set( u, await ( await r.fetch() ).body() ); await r.fulfill( { contentType: 'font/woff2', body: schriften.get( u ) } ).catch( () => {} ); } );
	await p.route( /datencheck-theme\/st[a-z-]*\.css/, ( r ) => r.fulfill( { contentType: 'text/css', body: r.request().url().includes( 'nur-blog' ) ? blog : ganz } ) );
	const groessen = ( process.env.BREITEN || '320x568 390x844 768x1024 1366x768' ).split( ' ' );
	for ( const groesse of groessen ) {
		const [ width, height ] = groesse.split( 'x' ).map( Number );
		await p.setViewportSize( { width, height } );
		const antwort = await p.goto( BASIS + pfad, { waitUntil: 'load' } );
		if ( ! antwort || 503 === antwort.status() ) { fehlt( `${ pfad } antwortet nicht` ); break; }
		// Alles aufklappen: Menü, Suche, Kommentarformular, Erklärungen
		await p.addStyleTag( { content: '*,*::before,*::after{transition:none!important;animation:none!important}' } );
		await p.evaluate( () => { document.querySelectorAll( 'details' ).forEach( ( d ) => { d.removeAttribute( 'name' ); d.open = true; } ); document.querySelectorAll( '[aria-expanded=false]' ).forEach( ( k ) => k.click() ); } );
		await p.waitForTimeout( 250 );
		const falsch = await p.evaluate( ( l ) => [ ...document.querySelectorAll( '[class]' ) ].flatMap( ( e ) => [ ...e.classList ].filter( ( k ) => l.includes( k ) ) ), seiten );
		if ( falsch.length ) fehlt( `${ pfad } ${ groesse }: Klasse, die in ${ NAME } fehlt: ${ [ ...new Set( falsch ) ].join( ' ' ) }` );
		for ( const art of groesse === groessen.at( -1 ) ? [ 'screen', 'print' ] : [ 'screen' ] ) {
			await p.emulateMedia( { media: art } );
			const wechsel = ( zu ) => p.evaluate( ( zu ) => new Promise( ( fertig ) => { const alt = [ ...document.querySelectorAll( 'link[rel=stylesheet]' ) ].find( ( l ) => /datencheck-theme\/st/.test( l.href ) ), neu = alt.cloneNode(); neu.href = alt.href.replace( /\?.*$/, '' ) + '?' + zu; neu.onload = async () => { alt.remove(); document.activeElement?.blur(); document.body.offsetHeight; await document.fonts.ready; requestAnimationFrame( () => requestAnimationFrame( () => fertig() ) ); }; alt.after( neu ); } ), zu );
			await wechsel( 'alles' );
			await p.evaluate( `window.vorher = ( ${ messen } )()` );
			await wechsel( 'nur-blog' );
			const [ anzahl, anders ] = await p.evaluate( `( ( nach ) => { const vor = window.vorher, unter = ( n ) => { const x = vor[ n ][ 1 ].split( ';' ), y = ( nach[ n ]?.[ 1 ] || '' ).split( ';' ); return x.map( ( z, m ) => z === y[ m ] ? '' : z + ' statt mit ${ NAME } ' + y[ m ] ).filter( Boolean ); };
				const alle = vor.map( ( v, n ) => n ).filter( ( n ) => vor[ n ][ 1 ] !== nach[ n ]?.[ 1 ] );
				// Am liebsten ein Element nennen, das nicht nur eine andere Größe hat, weil sich darin etwas geändert hat.
				const n = alle.find( ( n ) => unter( n ).some( ( z ) => ! /^(block-size|height|inline-size|width|perspective-origin|transform-origin|top|bottom|inset)/.test( z ) ) ) ?? alle[ 0 ];
				return [ vor.length, vor.length !== nach.length ? 'andere Zahl an Elementen' : alle.length ? alle.length + ' Elemente anders, zum Beispiel ' + vor[ n ][ 0 ] + ': ' + unter( n ).slice( 0, 4 ).join( ', ' ) : '' ]; } )( ( ${ messen } )() )` );
			zahl += anzahl;
			if ( anders ) fehlt( `${ pfad } ${ groesse } ${ art }: ${ anders }` );
		}
		await p.emulateMedia( { media: null } );
	}
	await p.close();
}
await b.close();
if ( ! schlecht ) console.log( `ok     ${ NAME } bewirkt auf ${ pfade.length } Seiten dasselbe wie stil.css (${ zahl } Elemente verglichen)` );
process.exit( schlecht ? 1 : 0 );
