// Geht durch die ganze Testwebsite: folgt jedem eigenen Link und liest jede Seite, auch die 2.470 Spielseiten. Ohne Browser, deshalb schnell.
// Aufruf: BASIS=http://127.0.0.1:8099 node test/rundgang.mjs [Startseiten…]
// Umgebung: ARBEITER (gleichzeitige Abrufe), TEIL=1/2 (jede zweite Seite, Links werden trotzdem alle gesammelt), HOECHSTENS (Seitenzahl), BERICHT (Datei für die ganze Liste)
//
// Die echte Website: ECHT=1 BASIS=https://fohlendaten.de node test/rundgang.mjs
// Dann geht es langsam, eine Seite nach der anderen mit PAUSE (Millisekunden) dazwischen, damit der Anbieter nicht blockt. Lehnt er etwas ab,
// wartet der Rundgang eine Minute. Dazu kommt, was die Testwebsite nicht hat: Platzhalter in Texten, fremde Server, fehlende Beschreibungen.
// AUSSENLINKS=1 prüft auch Links auf andere Websites. Mit STAND (Datei) und FRIST (Sekunden) hört er rechtzeitig auf und macht beim nächsten Aufruf
// weiter, Rückgabe dann 3. Vor dem Start: VORSCHAU (Schlüssel) und NAMEN (Muster, das nur in Impressum und Datenschutz stehen darf).
// Beides gehört nie ins Repository und nie in einen Lauf auf GitHub.
import fs from 'node:fs';
const BASIS = ( process.env.BASIS || 'http://127.0.0.1:8099' ).replace( /\/$/, '' );
const ECHT = !! process.env.ECHT, VORSCHAU = process.env.VORSCHAU || '', STAND = process.env.STAND || '';
const ARBEITER = +process.env.ARBEITER || ( ECHT ? 1 : 8 ), PAUSE = +( process.env.PAUSE ?? ( ECHT ? 600 : 0 ) ), FRIST = ( +process.env.FRIST || Infinity ) * 1000;
const NAMEN = process.env.NAMEN ? new RegExp( process.env.NAMEN, 'i' ) : null;
const warte = ms => new Promise( r => setTimeout( r, ms ) );
if ( process.env.GITHUB_ACTIONS && ( VORSCHAU || NAMEN ) ) throw new Error( 'Vorschau und Namen nie auf GitHub, die Protokolle sind öffentlich.' );
const HOECHSTENS = +process.env.HOECHSTENS || Infinity;
const [ teil, teile ] = ( process.env.TEIL || '1/1' ).split( '/' ).map( Number );
const start = process.argv.length > 2 ? process.argv.slice( 2 ) : [ '/' ];

const zeichen = { amp: '&', lt: '<', gt: '>', quot: '"', apos: "'", nbsp: '\u00a0', shy: '\u00ad' };
const klar = t => t.replace( /&(#x?[\da-f]+|\w+);/gi, ( g, z ) => z[ 0 ] === '#' ? String.fromCodePoint( z[ 1 ].toLowerCase() === 'x' ? parseInt( z.slice( 2 ), 16 ) : +z.slice( 1 ) ) : zeichen[ z ] ?? g );
const merkmal = ( marke, name ) => { const m = marke.match( new RegExp( `\\s${ name }\\s*=\\s*(?:"([^"]*)"|'([^']*)')`, 'i' ) ); return m ? klar( m[ 1 ] ?? m[ 2 ] ) : null; };

// Adressen, die der kleine Testserver nicht kennt oder die keine Seiten sind.
const AUSSEN = /^\/(wp-admin|wp-login\.php|wp-json|wp-comments-post\.php|xmlrpc\.php|wp-content|wp-includes|feed|comments)(\/|$)|\/feed\/?$|\.(xml|txt|ics|csv)$/;
// Kommen hier zufällige oder vom Tag abhängige Seiten heraus, zählt nur, dass sie antworten.
const ZUFALL = /^\/(saison|gladbacher)\/zufall\/?$/;
// Sprungziele, die erst ein Skript auswertet: ein Zustand wie „#ergebnis=3-0“, eine Minute, ein Spielstand wie „#45-2-1“ oder ein Spiel im Tippspiel.
const ZUSTAND = /=|^(top|grad-(minus-)?\d+|spiel-\d+|\d+-\d+|\d+(-\d-\d(-[ha])?|_.*)?)$/;

const seiten = new Map(), dateien = new Map(), anker = [], funde = new Map(), titel = new Map(), warten = [], hinweise = new Map(), aussen = new Map(), stoerungen = [];
const ohneSchluessel = text => VORSCHAU ? text.replaceAll( VORSCHAU, '…' ) : text;
const notiere = liste => ( art, text ) => { if ( ! liste.has( art ) ) liste.set( art, new Set() ); liste.get( art ).add( ohneSchluessel( text ) ); };
const fund = notiere( funde ), hinweis = notiere( hinweise );

function merke( ziel, von ) {
	let u;
	try { u = new URL( ziel, BASIS + von ); } catch { fund( 'Kaputte Adresse', `${ ziel } auf ${ von }` ); return; }
	if ( ! u.href.startsWith( BASIS + '/' ) ) {
		if ( /^https?:$/.test( u.protocol ) && ! aussen.has( u.href.split( '#' )[ 0 ] ) ) aussen.set( u.href.split( '#' )[ 0 ], von );
		return;
	}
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

const kopf = ECHT ? { 'user-agent': 'Mozilla/5.0 (Fohlendaten-Check)' } : {};
const nachricht = async ( weg, folgen = 'manual', method = 'GET' ) => {
	for ( let i = 0; ; i++ ) {
		try {
			const a = await fetch( BASIS + weg, { redirect: folgen, method, headers: kopf, signal: AbortSignal.timeout( 60000 ) } );
			if ( ! ECHT || i > 1 || ! ( a.status === 403 || a.status === 429 || a.status >= 500 ) ) return a;
			await a.arrayBuffer();
			stoerungen.push( `${ new Date().toISOString().slice( 11, 19 ) } UTC: ${ a.status } bei ${ weg }, Server ${ a.headers.get( 'server' ) || '?' }, Rest ${ a.headers.get( 'x-ws-ratelimit-remaining' ) ?? '?' }` );
		} catch ( e ) {
			if ( i > 1 ) throw e;
			if ( ECHT ) stoerungen.push( `${ new Date().toISOString().slice( 11, 19 ) } UTC: ${ e.cause?.code || e.name } bei ${ weg }` );
		}
		if ( ECHT ) await warte( +( process.env.NACHFASSEN ?? 60000 ) );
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
	// Auf „Vom Punkt“ springt „#milder“ oder „#milder-3“ zu einem Schützen. Auf „Ewige Tabelle“ ist es ein Verein, auf „Das hatten wir schon mal“ ein Paar aus zwei Saisons. Gültig ist, wen es in der Auswahl gibt.
	const schuetzen = html.match( /<select (?:data-schuetze|id="e-wer" data-vereine|id="z-a")[\s\S]*?<\/select>/ )?.[ 0 ] ?? '';
	s.wahl = new Set( [ ...schuetzen.matchAll( /<option value="([^"]+)"/g ) ].map( m => klar( m[ 1 ] ) ) );
	// Im Stundenplan der Anstoßzeiten ist es ein Feld wie „samstag-halb-vier“.
	for ( const m of html.matchAll( /\sdata-feld="([a-z-]+)"/g ) ) s.wahl.add( m[ 1 ] );
	// Auf „Die Geburtsorte“ ist es ein Spieler der Karte oder ein Jahr, auf „Gladbachs Torjäger“ ein Schütze. Beide stehen in den Daten der Seite.
	for ( const [ , art, daten ] of html.matchAll( /id="([wt])-daten">([\s\S]*?)<\/script>/g ) ) {
		const { leute } = JSON.parse( daten );
		if ( Array.isArray( leute ) ) for ( const l of leute ) [ l[ 0 ], ...( art === 'w' ? l[ 8 ] : [] ) ].forEach( ( w ) => s.wahl.add( String( w ) ) );
	}
	// Auf „Über wie viele Ecken?“ ist es ein Gladbacher, auf „Titelrennen“ eine Saison wie „1976-77“.
	const ecken = html.match( /data-ecken>\s*<script type="application\/json">([\s\S]*?)<\/script>/ )?.[ 1 ], rennen = html.match( /data-rennen>\s*<script type="application\/json">([\s\S]*?)<\/script>/ )?.[ 1 ];
	// Auf „Ihr schon wieder“ ist es ein Torschütze oder ein Verein.
	const gegner = html.match( /<select id="g-verein"[\s\S]*?<\/select>/ )?.[ 0 ] ?? '';
	for ( const m of gegner.matchAll( /<option value="([^"]+)"/g ) ) s.ids.add( `verein-${ m[ 1 ] }` );
	if ( ecken ) JSON.parse( ecken ).leute.forEach( ( l ) => s.wahl.add( String( l[ 0 ] ) ) );
	if ( rennen ) Object.keys( JSON.parse( rennen ).jahre ).forEach( ( j ) => s.ids.add( `${ j }-${ String( ( +j + 1 ) % 100 ).padStart( 2, '0' ) }` ) );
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

	if ( ECHT ) {
		// Was beim Öffnen lädt, kommt vom eigenen Server. Links auf andere Websites sind erlaubt.
		for ( const m of sicht.concat( ...( html.match( /<script\b[^>]*>/gi ) || [] ) ).matchAll( /<(img|source|script|iframe|video|audio|embed|link)\b[^>]*>/gi ) ) {
			if ( /^<link/i.test( m[ 0 ] ) && ! /stylesheet|preload|preconnect|prefetch|icon|manifest/i.test( merkmal( m[ 0 ], 'rel' ) || '' ) ) continue;
			for ( const x of [ 'src', 'href', 'srcset', 'poster' ].map( n => merkmal( m[ 0 ], n ) ).filter( Boolean ) ) {
				const fremd = x.match( /(?:^|\s)((?:https?:)?\/\/[^\s,]+)/g )?.map( y => y.trim() ).filter( y => new URL( y, BASIS ).origin !== new URL( BASIS ).origin );
				if ( fremd?.length ) fund( 'Lädt von einem fremden Server', `${ weg }: ${ fremd[ 0 ].slice( 0, 120 ) }` );
			}
		}
		if ( VORSCHAU && html.includes( VORSCHAU ) ) fund( 'Der Schlüssel der Vorschau steht auf der Seite', weg );
	}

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

	if ( ECHT ) {
		// Kann auch eine Ergänzung in einem Zitat sein, deshalb nur ein Hinweis.
		const offen = text.match( /\[[A-ZÄÖÜ][^[\]]{3,200}\]/ );
		if ( offen ) hinweis( 'Text in eckigen Klammern', `${ weg }: ${ offen[ 0 ].slice( 0, 100 ) }` );
		const kurzcode = text.match( /\[\/?[a-z][a-z_-]{3,}[^[\]]*\]/ );
		if ( kurzcode ) fund( 'Kurzcode nicht ausgeführt', `${ weg }: ${ kurzcode[ 0 ].slice( 0, 100 ) }` );
		if ( NAMEN && ! /^\/(impressum|datenschutz)\//.test( weg ) && NAMEN.test( html ) ) fund( 'Name außerhalb von Impressum und Datenschutz', weg );
		if ( /critical error on this website|kritischen Fehler/.test( text ) ) fund( 'Nur die Fehlerseite von WordPress', weg );
		if ( s.dauer > 4000 ) hinweis( 'Langsamer als vier Sekunden', `${ weg }: ${ ( s.dauer / 1000 ).toFixed( 1 ) } s` );
	}

	const h1 = ( sicht.match( /<h1\b/gi ) || [] ).length;
	if ( h1 !== 1 ) fund( 'Zahl der h1 ist nicht eins', `${ weg }: ${ h1 }` );
	const t = klar( ( html.match( /<title>([\s\S]*?)<\/title>/i ) || [ , '' ] )[ 1 ] ).trim();
	if ( ! t ) fund( 'Seite ohne Titel', weg );
	// Mit dem Vorschaulink steht jede Seite auf noindex, das sagt dann nichts.
	const noindex = ! VORSCHAU && /<meta[^>]+name=["']robots["'][^>]+noindex/i.test( html );
	const kanon = html.match( /<link[^>]+rel=["']canonical["'][^>]*>/i ), ziel = kanon && merkmal( kanon[ 0 ], 'href' );
	if ( ziel && ! ziel.startsWith( BASIS ) ) fund( 'Canonical zeigt nach außen', `${ weg }: ${ ziel }` );
	if ( ! noindex && ziel && ziel === BASIS + weg ) {
		if ( titel.has( t ) ) fund( 'Zwei Seiten mit demselben Titel', `„${ t }“: ${ titel.get( t ) } und ${ weg }` );
		else titel.set( t, weg );
		const b = html.match( /<meta[^>]+name=["']description["'][^>]*>/i ), inhalt = b ? merkmal( b[ 0 ], 'content' ) || '' : '';
		// Seiten der ersten Ebene bekommen ihre Beschreibung in WordPress, die erfundenen auf der Testwebsite haben keine.
		if ( ! inhalt ) ( ECHT || weg.split( '/' ).length > 3 ) && ! weg.startsWith( '/category/' ) && fund( 'Seite für Suchmaschinen ohne Beschreibung', weg );
		else if ( [ ...inhalt ].length > 160 ) fund( 'Beschreibung länger als 160 Zeichen', `${ weg }: ${ [ ...inhalt ].length }` );
	}
	for ( const m of html.matchAll( /<script[^>]+application\/ld\+json[^>]*>([\s\S]*?)<\/script>/gi ) ) {
		try { JSON.parse( m[ 1 ] ); } catch ( e ) { fund( 'Strukturierte Daten kaputt', `${ weg }: ${ e.message }` ); }
	}
}

if ( VORSCHAU ) {
	const a = await fetch( `${ BASIS }/?fd_vorschau=${ VORSCHAU }`, { redirect: 'manual', headers: kopf } );
	await a.arrayBuffer();
	kopf.cookie = a.headers.getSetCookie().map( x => x.split( ';' )[ 0 ] ).join( '; ' );
	if ( ! kopf.cookie.includes( 'dcw_start=' ) ) { console.log( 'FEHLER Der Vorschaulink gilt nicht.' ); process.exit( 1 ); }
}

// Zwischenstand: Nach einer Unterbrechung geht es dort weiter, wo der Rundgang aufgehört hat.
const listen = { funde, hinweise }, tabellen = { dateien, titel, aussen };
let geprueft = new Set(), zeit = 0;
function sichere() {
	if ( ! STAND ) return;
	const offen = [ ...warten, ...unterwegs ];
	fs.writeFileSync( STAND + '.neu', JSON.stringify( {
		offen, anker, stoerungen, geprueft: [ ...geprueft ], zeit: zeit + performance.now(),
		seiten: [ ...seiten ].map( ( [ w, s ] ) => [ w, { ...s, ids: s.ids && [ ...s.ids ], wahl: s.wahl && [ ...s.wahl ] } ] ),
		...Object.fromEntries( Object.entries( listen ).map( ( [ n, l ] ) => [ n, [ ...l ].map( ( [ k, v ] ) => [ k, [ ...v ] ] ) ] ) ),
		...Object.fromEntries( Object.entries( tabellen ).map( ( [ n, l ] ) => [ n, [ ...l ] ] ) ),
	} ) );
	fs.renameSync( STAND + '.neu', STAND );
}
const unterwegs = new Set();
if ( STAND && fs.existsSync( STAND ) ) {
	const z = JSON.parse( fs.readFileSync( STAND, 'utf8' ) );
	z.seiten.forEach( ( [ w, s ] ) => seiten.set( w, { ...s, ids: s.ids && new Set( s.ids ), wahl: s.wahl && new Set( s.wahl ) } ) );
	Object.entries( listen ).forEach( ( [ n, l ] ) => z[ n ].forEach( ( [ k, v ] ) => l.set( k, new Set( v ) ) ) );
	Object.entries( tabellen ).forEach( ( [ n, l ] ) => z[ n ].forEach( ( [ k, v ] ) => l.set( k, v ) ) );
	warten.push( ...z.offen ); anker.push( ...z.anker ); stoerungen.push( ...z.stoerungen ); geprueft = new Set( z.geprueft ); zeit = z.zeit;
}
const vorbei = () => performance.now() > FRIST;
const pausiere = ( was ) => { sichere(); console.log( `Zwischenstand: ${ was }` ); process.exit( 3 ); };

if ( ! seiten.size ) start.forEach( s => merke( s, '/' ) );
let laufend = 0, nummer = 0, seit = 0;
await new Promise( ( fertig, schief ) => {
	const weiter = () => {
		if ( ( ! warten.length || vorbei() ) && ! laufend ) return fertig();
		while ( warten.length && laufend < ARBEITER && ! vorbei() ) {
			const weg = warten.shift();
			// Mit TEIL lesen alle Läufe die Übersichtsseiten, die Seiten in der Tiefe teilen sie auf.
			if ( teile > 1 && weg.split( '/' ).length > 3 && nummer++ % teile !== teil - 1 ) continue;
			laufend++;
			unterwegs.add( weg );
			lies( weg ).catch( e => fund( 'Abruf scheitert', `${ weg }: ${ e.message }` ) ).then( () => {
				unterwegs.delete( weg );
				if ( ++seit % 50 === 0 ) sichere();
				return PAUSE && warte( PAUSE );
			} ).finally( () => { laufend--; weiter(); } );
		}
		if ( ! warten.length && ! laufend ) fertig();
	};
	try { weiter(); } catch ( e ) { schief( e ); }
} );
if ( warten.length ) pausiere( `${ seiten.size - warten.length } Seiten gelesen, ${ warten.length } stehen noch an` );

for ( const [ weg, id, von ] of anker ) {
	const s = seiten.get( weg );
	if ( s?.ids && ! s.ids.has( id ) && ! s.wahl.has( id.replace( /-\d+$/, '' ) ) && ! ZUSTAND.test( id ) ) fund( 'Sprungziel fehlt', `${ weg }#${ id } (auf ${ von })` );
}
const liste = [ ...dateien ].filter( ( [ d ] ) => ! geprueft.has( d ) );
await Promise.all( Array.from( { length: ECHT ? ARBEITER : 8 }, async () => {
	for ( let d; ! vorbei() && ( d = liste.shift() ); ) {
		const a = await nachricht( d[ 0 ], 'follow', ECHT ? 'HEAD' : 'GET' ).catch( () => null );
		await a?.arrayBuffer();
		if ( ! a?.ok ) fund( 'Datei fehlt', `${ d[ 0 ] } (auf ${ d[ 1 ] })` );
		geprueft.add( d[ 0 ] );
		if ( ++seit % 50 === 0 ) sichere();
		if ( PAUSE ) await warte( PAUSE / 3 );
	}
} ) );
if ( liste.length ) pausiere( `alle Seiten gelesen, ${ liste.length } Dateien stehen noch an` );

// Links auf andere Websites: Viele sperren Programme aus, deshalb zählt nur, was es sicher nicht mehr gibt.
if ( process.env.AUSSENLINKS ) {
	const fremde = [ ...aussen ].filter( ( [ d ] ) => ! geprueft.has( d ) ), unklar = [];
	const tot = ( ziel, was, von ) => fund( 'Link auf eine andere Website ist tot', `${ ziel } (${ was }, auf ${ von })` );
	// Bei „zu viele Aufrufe“ sagt die andere Seite meist, wie lange wir warten sollen.
	const draussen = async ( ziel, versuche = 2 ) => {
		for ( let i = 0; ; i++ ) {
			const a = await fetch( ziel, { headers: { 'user-agent': 'Mozilla/5.0 (compatible; Linkcheck/1.0)' }, signal: AbortSignal.timeout( 30000 ) } );
			if ( a.status !== 429 || i + 1 >= versuche ) return a;
			await a.body?.cancel();
			await warte( Math.min( 60, ( +a.headers.get( 'retry-after' ) || 3 ) + 1 + 3 * i ) * 1000 );
		}
	};

	// Wikipedia, Commons und Wikidata geben über ihre Schnittstelle für 50 Seiten auf einmal Auskunft.
	const wiki = new Map();
	for ( const d of fremde ) {
		const u = new URL( d[ 0 ] );
		if ( ! /(^|\.)(wikipedia|wikimedia|wikidata)\.org$/.test( u.host ) || ! u.pathname.startsWith( '/wiki/' ) || u.search || /^\/wiki\/(Special|Spezial):/.test( u.pathname ) ) continue;
		if ( ! wiki.has( u.host ) ) wiki.set( u.host, [] );
		wiki.get( u.host ).push( [ ...d, decodeURIComponent( u.pathname.slice( 6 ) ).replaceAll( '_', ' ' ) ] );
	}
	for ( const [ host, seitenDort ] of wiki ) {
		while ( seitenDort.length && ! vorbei() ) {
			const block = seitenDort.splice( 0, 50 );
			try {
				const a = await draussen( `https://${ host }/w/api.php?action=query&format=json&formatversion=2&titles=${ encodeURIComponent( block.map( ( d ) => d[ 2 ] ).join( '|' ) ) }`, 8 );
				const { query } = await a.json();
				const heisst = new Map( ( query.normalized || [] ).map( ( n ) => [ n.from, n.to ] ) ), stand = new Map( query.pages.map( ( s ) => [ s.title, s ] ) );
				for ( const [ ziel, von, name ] of block ) {
					const s = stand.get( heisst.get( name ) ?? name );
					if ( ! s ) unklar.push( `${ host } kennt den Titel nicht` );
					else if ( s.invalid || ( s.missing && ! s.known ) ) tot( ziel, 'gibt es nicht', von );
					geprueft.add( ziel );
				}
			} catch { block.forEach( ( [ ziel ] ) => { unklar.push( `${ host } gibt keine Auskunft` ); geprueft.add( ziel ); } ); }
			sichere();
			await warte( PAUSE );
		}
	}

	// Alle übrigen einzeln, reihum durch die Websites, damit keine viele Aufrufe hintereinander bekommt.
	const rest = fremde.filter( ( [ d ] ) => ! geprueft.has( d ) ), je = new Map();
	rest.forEach( ( d ) => { const h = new URL( d[ 0 ] ).host; d.push( je.get( h ) || 0 ); je.set( h, d[ 2 ] + 1 ); } );
	rest.sort( ( x, y ) => x[ 2 ] - y[ 2 ] );
	await Promise.all( Array.from( { length: 3 }, async () => {
		for ( let d; ! vorbei() && ( d = rest.shift() ); ) {
			let was = '';
			for ( let i = 0; i < 2; i++ ) {
				try {
					const a = await draussen( d[ 0 ] );
					await a.body?.cancel();
					was = a.status === 404 || a.status === 410 ? String( a.status ) : '';
					if ( ! was && ! a.ok ) unklar.push( `${ new URL( d[ 0 ] ).host } antwortet mit ${ a.status }` );
				} catch ( e ) {
					was = e.cause?.code === 'ENOTFOUND' ? 'Adresse gibt es nicht' : '';
					if ( ! was ) unklar.push( `${ new URL( d[ 0 ] ).host }: ${ e.cause?.code || e.name }` );
				}
				if ( ! was ) break;
				await warte( PAUSE * 5 );
			}
			if ( was ) tot( d[ 0 ], was, d[ 1 ] );
			geprueft.add( d[ 0 ] );
			if ( ++seit % 50 === 0 ) sichere();
			await warte( PAUSE );
		}
	} ) );
	for ( const x of new Set( unklar ) ) hinweis( 'Andere Website lässt sich nicht prüfen', `${ x } (${ unklar.filter( ( y ) => y === x ).length }-mal)` );
	if ( rest.length ) pausiere( `alle eigenen Seiten und Dateien geprüft, ${ rest.length } Links auf andere Websites stehen noch an` );
}

const gelesen = [ ...seiten ].filter( ( [ , s ] ) => s.dauer );
const rang = feld => gelesen.sort( ( a, b ) => b[ 1 ][ feld ] - a[ 1 ][ feld ] ).slice( 0, 5 );
console.log( `${ gelesen.length } Seiten gelesen, ${ dateien.size } Dateien geprüft, ${ Math.round( ( zeit + performance.now() ) / 1000 ) } Sekunden` );
console.log( 'Am langsamsten:', rang( 'dauer' ).map( ( [ w, s ] ) => `${ w } ${ Math.round( s.dauer ) } ms` ).join( ', ' ) );
console.log( 'Am größten:', rang( 'kb' ).map( ( [ w, s ] ) => `${ w } ${ Math.round( s.kb ) } KB` ).join( ', ' ) );
let anzahl = 0;
for ( const [ art, l ] of funde ) {
	anzahl += l.size;
	console.log( `\nFEHLER ${ art }: ${ l.size }` );
	[ ...l ].slice( 0, 12 ).forEach( x => console.log( '  ' + x ) );
	if ( l.size > 12 ) console.log( `  … und ${ l.size - 12 } weitere` );
}
for ( const [ art, l ] of hinweise ) console.log( `\nHinweis ${ art }: ${ l.size }\n  ` + [ ...l ].slice( 0, 12 ).join( '\n  ' ) );
if ( stoerungen.length ) console.log( `\nAbgelehnt oder abgebrochen, danach noch einmal versucht: ${ stoerungen.length }\n  ` + stoerungen.slice( 0, 12 ).join( '\n  ' ) );
if ( process.env.BERICHT ) {
	const absatz = ( [ a, l ] ) => `## ${ a } (${ [ ...l ].length })\n\n${ [ ...l ].map( x => '- ' + x ).join( '\n' ) }\n`;
	fs.writeFileSync( process.env.BERICHT, [
		`${ gelesen.length } Seiten, ${ dateien.size } Dateien${ process.env.AUSSENLINKS ? ` und ${ aussen.size } Links auf andere Websites` : '' } geprüft, ${ Math.round( ( zeit + performance.now() ) / 60000 ) } Minuten.\n`,
		...[ ...funde ].map( absatz ), ...[ ...hinweise ].map( ( [ a, l ] ) => absatz( [ 'Hinweis: ' + a, l ] ) ), ...( stoerungen.length ? [ absatz( [ 'Abgelehnte Aufrufe, danach noch einmal versucht', stoerungen ] ) ] : [] ),
	].join( '\n' ) );
}
// Wer nur eine Handvoll Seiten findet, hat keine Website vor sich, sondern einen Fehler im Aufbau.
if ( gelesen.length < Math.min( 50, HOECHSTENS ) ) { console.log( 'FEHLER Zu wenige Seiten gefunden' ); anzahl++; }
console.log( `\n${ anzahl } Funde` );
process.exit( anzahl ? 1 : 0 );
