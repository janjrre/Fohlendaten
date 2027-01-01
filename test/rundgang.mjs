// Geht durch die ganze Testwebsite: folgt jedem eigenen Link und liest jede Seite, auch die 2.470 Spielseiten. Ohne Browser, deshalb schnell.
// Aufruf: BASIS=http://127.0.0.1:8099 node test/rundgang.mjs [Startseiten…]
// Umgebung: ARBEITER (gleichzeitige Abrufe), TEIL=1/2 (jede zweite Seite, Links werden trotzdem alle gesammelt), HOECHSTENS (Seitenzahl), BERICHT (Datei für die ganze Liste)
import fs from 'node:fs';
const BASIS = ( process.env.BASIS || 'http://127.0.0.1:8099' ).replace( /\/$/, '' );
const HOECHSTENS = +process.env.HOECHSTENS || Infinity;
const [ teil, teile ] = ( process.env.TEIL || '1/1' ).split( '/' ).map( Number );
const start = process.argv.length > 2 ? process.argv.slice( 2 ) : [ '/' ];

const zeichen = { amp: '&', lt: '<', gt: '>', quot: '"', apos: "'", nbsp: '\u00a0', shy: '\u00ad' };
const klar = t => t.replace( /&(#x?[\da-f]+|\w+);/gi, ( g, z ) => z[ 0 ] === '#' ? String.fromCodePoint( z[ 1 ].toLowerCase() === 'x' ? parseInt( z.slice( 2 ), 16 ) : +z.slice( 1 ) ) : zeichen[ z ] ?? g );
const merkmal = ( marke, name ) => { const m = marke.match( new RegExp( `\\s${ name }\\s*=\\s*(?:"([^"]*)"|'([^']*)')`, 'i' ) ); return m ? klar( m[ 1 ] ?? m[ 2 ] ) : null; };

// Adressen, die der kleine Testserver nicht kennt oder die keine Seiten sind.
const AUSSEN = /^\/(wp-admin|wp-login\.php|wp-json|wp-comments-post\.php|xmlrpc\.php|wp-content|wp-includes|feed|comments)(\/|$)|\/feed\/?$|\.(xml|txt|ics)$/;
// Kommen hier zufällige oder vom Tag abhängige Seiten heraus, zählt nur, dass sie antworten.
const ZUFALL = /^\/(saison|gladbacher)\/zufall\/?$/;
// Sprungziele, die erst ein Skript auswertet: ein Zustand wie „#ergebnis=3-0“, eine Minute oder ein Spiel im Tippspiel.
const ZUSTAND = /=|^(top|spiel-\d+|\d+(_.*)?)$/;

const seiten = new Map(), dateien = new Map(), anker = [], funde = new Map(), titel = new Map(), warten = [];
const fund = ( art, text ) => { if ( ! funde.has( art ) ) funde.set( art, new Set() ); funde.get( art ).add( text ); };

function merke( ziel, von ) {
	let u;
	try { u = new URL( ziel, BASIS + von ); } catch { fund( 'Kaputte Adresse', `${ ziel } auf ${ von }` ); return; }
	if ( ! u.href.startsWith( BASIS + '/' ) ) return;
	const weg = u.pathname + u.search;
	if ( u.hash.length > 1 ) anker.push( [ weg, decodeURIComponent( u.hash.slice( 1 ) ), von ] );
	if ( AUSSEN.test( u.pathname ) ) {
		if ( /^\/wp-(content|includes)\//.test( u.pathname ) && ! dateien.has( u.pathname ) ) dateien.set( u.pathname, von );
		return;
	}
	// Eingaben aus Suche, Vergleich und Kommentaren ergeben unendlich viele Adressen.
	if ( u.search && ! /^\?s=[^&]*$/.test( u.search ) ) return;
	if ( seiten.has( weg ) || seiten.size >= HOECHSTENS ) return;
	seiten.set( weg, { von } );
	warten.push( weg );
}

const nachricht = async ( weg, folgen = 'manual' ) => {
	for ( let i = 0; ; i++ ) {
		try { return await fetch( BASIS + weg, { redirect: folgen, signal: AbortSignal.timeout( 60000 ) } ); } catch ( e ) { if ( i > 1 ) throw e; }
	}
};

async function lies( weg ) {
	const s = seiten.get( weg ), los = performance.now();
	let a = await nachricht( weg );
	s.code = a.status;
	if ( a.status >= 300 && a.status < 400 ) {
		const ziel = a.headers.get( 'location' ) || '';
		await a.arrayBuffer();
		if ( ! ZUFALL.test( weg ) ) fund( 'Link führt über eine Umleitung', `${ weg } → ${ ziel.replace( BASIS, '' ) } (auf ${ s.von })` );
		merke( ziel, weg );
		return;
	}
	const html = await a.text();
	s.dauer = performance.now() - los;
	s.kb = html.length / 1024;
	if ( a.status !== 200 ) { fund( 'Seite antwortet mit ' + a.status, `${ weg } (auf ${ s.von })` ); return; }
	if ( ! /<\/html>\s*$/.test( html ) ) fund( 'Seite bricht ab', weg );

	s.ids = new Set( [ ...html.matchAll( /\sid=(?:"([^"]+)"|'([^']+)')/g ) ].map( m => klar( m[ 1 ] ?? m[ 2 ] ) ) );
	// Auf „Vom Punkt“ springt „#milder“ oder „#milder-3“ zu einem Schützen. Gültig ist, wen es in der Auswahl gibt.
	const schuetzen = html.match( /<select data-schuetze[\s\S]*?<\/select>/ )?.[ 0 ] ?? '';
	s.wahl = new Set( [ ...schuetzen.matchAll( /<option value="([^"]+)"/g ) ].map( m => klar( m[ 1 ] ) ) );
	// Auf „Die Geburtsorte“ ist es ein Spieler der Karte oder ein Jahr.
	const karte = html.match( /id="w-daten">([\s\S]*?)<\/script>/ )?.[ 1 ];
	if ( karte ) for ( const [ wer, , , , , , , , jahre ] of JSON.parse( karte ).leute ) [ wer, ...jahre ].forEach( ( w ) => s.wahl.add( String( w ) ) );
	// Alles ohne Skripte und Stile, denn dort sind „null“ und „undefined“ erlaubt.
	const sicht = html.replace( /<(script|style|noscript|template)\b[\s\S]*?<\/\1>/gi, ' ' ).replace( /<!--[\s\S]*?-->/g, ' ' );
	for ( const m of sicht.matchAll( /<a\b[^>]*>/gi ) ) {
		const ziel = merkmal( m[ 0 ], 'href' );
		if ( ziel === '' ) fund( 'Leerer Link', weg );
		if ( ziel ) merke( ziel, weg );
	}
	for ( const m of sicht.matchAll( /<(img|source|link|script)\b[^>]*>/gi ) ) {
		const src = [ merkmal( m[ 0 ], 'src' ), ...( merkmal( m[ 0 ], 'srcset' ) || '' ).split( /,\s+/ ).map( x => x.trim().split( /\s+/ )[ 0 ] ) ].filter( Boolean );
		src.forEach( x => { if ( ! x.startsWith( 'data:' ) ) merke( x, weg ); } );
		if ( /^<img/i.test( m[ 0 ] ) && merkmal( m[ 0 ], 'alt' ) === null ) fund( 'Bild ohne Alternativtext', `${ weg }: ${ src[ 0 ] || '' }` );
	}
	const doppelt = [ ...sicht.matchAll( /\sid=(?:"([^"]+)"|'([^']+)')/g ) ].map( m => m[ 1 ] ?? m[ 2 ] ).filter( ( x, i, l ) => l.indexOf( x ) !== i );
	if ( doppelt.length ) fund( 'Dieselbe id zweimal', `${ weg }: ${ [ ...new Set( doppelt ) ].slice( 0, 4 ).join( ', ' ) }` );

	// Kästen trennen Wörter, Auszeichnungen im Satz nicht.
	const text = klar( sicht.replace( /<\/?(a|abbr|b|cite|em|i|mark|q|small|span|strong|sub|sup|time|wbr)\b[^>]*>/gi, '' ).replace( /<[^>]+>/g, ' ' ) ).replace( /\s+/g, ' ' );
	for ( const [ was, muster ] of [
		[ 'PHP-Meldung auf der Seite', /(Fatal error|Warning|Notice|Deprecated): .{0,120}/ ],
		[ 'Platzhalter auf der Seite', /\b(NaN|undefined|Infinity|INF|NAN)\b.{0,40}|%\d?\$?[sd]\b.{0,40}|\{\{?[a-z_]+\}?\}|(^|[\s(])Array([\s,.)]|$)/ ],
		[ 'Doppeltes Satzzeichen', /[^.…]\.\.(?!\.)(\s|$)|,,|\s[,;](\s|$)|\(\s*\)|„\s*“/ ],
		[ 'Datum vor 1900 oder leer', /\b(30\. November -0001|1\. Januar 1970)\b/ ],
	] ) {
		const m = text.match( muster );
		if ( m ) fund( was, `${ weg }: „…${ text.slice( Math.max( 0, m.index - 30 ), m.index + m[ 0 ].length + 10 ).trim() }…“` );
	}

	const h1 = ( sicht.match( /<h1\b/gi ) || [] ).length;
	if ( h1 !== 1 ) fund( 'Zahl der h1 ist nicht eins', `${ weg }: ${ h1 }` );
	const t = klar( ( html.match( /<title>([\s\S]*?)<\/title>/i ) || [ , '' ] )[ 1 ] ).trim();
	if ( ! t ) fund( 'Seite ohne Titel', weg );
	const noindex = /<meta[^>]+name=["']robots["'][^>]+noindex/i.test( html );
	const kanon = html.match( /<link[^>]+rel=["']canonical["'][^>]*>/i ), ziel = kanon && merkmal( kanon[ 0 ], 'href' );
	if ( ziel && ! ziel.startsWith( BASIS ) ) fund( 'Canonical zeigt nach außen', `${ weg }: ${ ziel }` );
	if ( ! noindex && ziel && ziel === BASIS + weg ) {
		if ( titel.has( t ) ) fund( 'Zwei Seiten mit demselben Titel', `„${ t }“: ${ titel.get( t ) } und ${ weg }` );
		else titel.set( t, weg );
		const b = html.match( /<meta[^>]+name=["']description["'][^>]*>/i ), inhalt = b ? merkmal( b[ 0 ], 'content' ) || '' : '';
		// Seiten der ersten Ebene bekommen ihre Beschreibung in WordPress, die erfundenen auf der Testwebsite haben keine.
		if ( ! inhalt ) weg.split( '/' ).length > 3 && ! weg.startsWith( '/category/' ) && fund( 'Seite für Suchmaschinen ohne Beschreibung', weg );
		else if ( [ ...inhalt ].length > 160 ) fund( 'Beschreibung länger als 160 Zeichen', `${ weg }: ${ [ ...inhalt ].length }` );
	}
	for ( const m of html.matchAll( /<script[^>]+application\/ld\+json[^>]*>([\s\S]*?)<\/script>/gi ) ) {
		try { JSON.parse( m[ 1 ] ); } catch ( e ) { fund( 'Strukturierte Daten kaputt', `${ weg }: ${ e.message }` ); }
	}
}

start.forEach( s => merke( s, '/' ) );
let laufend = 0, nummer = 0;
await new Promise( ( fertig, schief ) => {
	const weiter = () => {
		if ( ! warten.length && ! laufend ) return fertig();
		while ( warten.length && laufend < ( +process.env.ARBEITER || 8 ) ) {
			const weg = warten.shift();
			// Mit TEIL lesen alle Läufe die Übersichtsseiten, die Seiten in der Tiefe teilen sie auf.
			if ( teile > 1 && weg.split( '/' ).length > 3 && nummer++ % teile !== teil - 1 ) continue;
			laufend++;
			lies( weg ).catch( e => fund( 'Abruf scheitert', `${ weg }: ${ e.message }` ) ).finally( () => { laufend--; weiter(); } );
		}
		if ( ! warten.length && ! laufend ) fertig();
	};
	try { weiter(); } catch ( e ) { schief( e ); }
} );

for ( const [ weg, id, von ] of anker ) {
	const s = seiten.get( weg );
	if ( s?.ids && ! s.ids.has( id ) && ! s.wahl.has( id.replace( /-\d+$/, '' ) ) && ! ZUSTAND.test( id ) ) fund( 'Sprungziel fehlt', `${ weg }#${ id } (auf ${ von })` );
}
const liste = [ ...dateien ];
await Promise.all( Array.from( { length: 8 }, async () => {
	for ( let d; ( d = liste.shift() ); ) {
		const a = await nachricht( d[ 0 ], 'follow' ).catch( () => null );
		await a?.arrayBuffer();
		if ( ! a?.ok ) fund( 'Datei fehlt', `${ d[ 0 ] } (auf ${ d[ 1 ] })` );
	}
} ) );

const gelesen = [ ...seiten ].filter( ( [ , s ] ) => s.dauer );
const rang = feld => gelesen.sort( ( a, b ) => b[ 1 ][ feld ] - a[ 1 ][ feld ] ).slice( 0, 5 );
console.log( `${ gelesen.length } Seiten gelesen, ${ dateien.size } Dateien geprüft, ${ Math.round( performance.now() / 1000 ) } Sekunden` );
console.log( 'Am langsamsten:', rang( 'dauer' ).map( ( [ w, s ] ) => `${ w } ${ Math.round( s.dauer ) } ms` ).join( ', ' ) );
console.log( 'Am größten:', rang( 'kb' ).map( ( [ w, s ] ) => `${ w } ${ Math.round( s.kb ) } KB` ).join( ', ' ) );
let anzahl = 0;
for ( const [ art, l ] of funde ) {
	anzahl += l.size;
	console.log( `\nFEHLER ${ art }: ${ l.size }` );
	[ ...l ].slice( 0, 12 ).forEach( x => console.log( '  ' + x ) );
	if ( l.size > 12 ) console.log( `  … und ${ l.size - 12 } weitere` );
}
if ( process.env.BERICHT ) fs.writeFileSync( process.env.BERICHT, [ ...funde ].map( ( [ a, l ] ) => `## ${ a }\n${ [ ...l ].join( '\n' ) }\n` ).join( '\n' ) );
// Wer nur eine Handvoll Seiten findet, hat keine Website vor sich, sondern einen Fehler im Aufbau.
if ( gelesen.length < Math.min( 50, HOECHSTENS ) ) { console.log( 'FEHLER Zu wenige Seiten gefunden' ); anzahl++; }
console.log( `\n${ anzahl } Funde` );
process.exit( anzahl ? 1 : 0 );
