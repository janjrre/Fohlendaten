// Prüft, was sich auf den Seiten bewegt: Spielstand, Schieberegler, Kommentarformular, Menü.
// node verhalten.mjs [chromium|webkit|firefox]   Umgebung: BASIS, KEKS, PROXY, PLAYWRIGHT, CHROME, SPIELE, SUCHE, VORSCHLAG, VERGLEICH, BEITRAG, RECHNER, SAISON, QUIZ, GEBURT, BEGRIFF, ARCHIV, ZEITEN, TRAINER, BANK, CHANCE, HEIM, SCHAL, RAETSEL, DUELLE, ELF, JELF, ECKEN, POKAL, ALBUM, HEFT, ABPFIFF, PROGNOSE, JEDES, AUSWAERTS, MINUTEN, TORE, TORSEITE, SPIELTAG, DEINE, TIPP, DABEI, SPIELER, PROFI, ZWEI (Pfade)
import { createRequire } from 'node:module';
const pw = createRequire( import.meta.url )( process.env.PLAYWRIGHT || 'playwright' );
const art = process.argv[2] || 'chromium';
const BASIS = process.env.BASIS || 'http://127.0.0.1:8099';
const liste = ( n ) => ( process.env[ n ] || '' ).split( ' ' ).filter( Boolean );
const b = await pw[ art ].launch( art === 'chromium' ? { executablePath: process.env.CHROME || undefined, args: [ '--no-sandbox' ], proxy: process.env.PROXY ? { server: process.env.PROXY } : undefined } : {} );
// Geschützte Seiten brauchen den Keks der Vorschau.
const seite = async ( opt ) => { const p = await b.newPage( opt ); await p.addInitScript( () => { Element.prototype.checkVisibility ??= function () { return this.getClientRects().length > 0 && getComputedStyle( this ).visibility !== 'hidden'; }; } ); if ( process.env.KEKS ) await p.context().addCookies( [ { name: process.env.KEKS.split( '=' )[ 0 ], value: process.env.KEKS.split( '=' ).slice( 1 ).join( '=' ), url: BASIS } ] ); return p; };
let fehler = 0;
const melde = ( gut, text ) => { console.log( ( gut ? 'ok     ' : 'FEHLER ' ) + text ); if ( ! gut ) fehler++; };

for ( const [ w, h ] of [ [ 390, 844 ], [ 1366, 768 ] ] ) {
	for ( const s of liste( 'SPIELE' ) ) {
		const p = await seite( { viewport: { width: w, height: h } } );
		await p.goto( BASIS + s, { waitUntil: 'load' } );
		const r = await p.evaluate( async () => {
			const soll = [ ...document.querySelectorAll( '[data-stand]' ) ].map( ( e ) => e.dataset.stand + ' ' + e.dataset.wo ), ist = [];
			const lies = () => { const t = document.querySelector( '[data-tore]' ).textContent + ' ' + document.querySelector( '[data-ort]' ).textContent; if ( ist.at( -1 ) !== t ) ist.push( t ); };
			for ( let y = 0; y < document.body.scrollHeight - innerHeight; y += 45 ) { scrollTo( 0, y ); await new Promise( ( f ) => requestAnimationFrame( () => requestAnimationFrame( f ) ) ); lies(); }
			return { soll, ist: ist.slice( 1 ) };
		} );
		melde( JSON.stringify( r.soll ) === JSON.stringify( r.ist ), `${ s } ${ w }: ${ r.ist.length } von ${ r.soll.length } Ständen erscheinen` + ( r.ist.length === r.soll.length ? '' : ' ' + JSON.stringify( r ) ) );
		await p.close();
	}
}

// Suche: Über den Ergebnissen steht das Suchwort im Feld und lässt sich gleich ändern.
for ( const s of liste( 'SUCHE' ) ) {
	const p = await seite( { viewport: { width: 390, height: 844 } } );
	await p.goto( BASIS + s, { waitUntil: 'load' } );
	const feld = p.locator( 'main [role="search"] input' ), wort = await feld.inputValue();
	await feld.fill( 'Dortmud' );
	await feld.press( 'Enter' );
	await p.waitForURL( /s=Dortmud/ );
	melde( decodeURIComponent( s ).endsWith( '=' + wort ) && await feld.inputValue() === 'Dortmud' && await p.locator( 'main a[href*="Dortmund"]' ).count() > 0, `${ s }: Das Suchwort lässt sich auf der Ergebnisseite ändern` );
	await p.close();
}

for ( const s of liste( 'VORSCHLAG' ) ) {
	const p = await seite( { viewport: { width: 390, height: 844 } } ), anfragen = [];
	p.on( 'request', ( r ) => anfragen.push( r.url() ) );
	await p.goto( BASIS + s, { waitUntil: 'load' } );
	const feld = p.locator( 'main .suche input' ).first(), zeilen = p.locator( 'main .vorschlag' ), wer = () => p.evaluate( () => document.activeElement.closest( '.vorschlag' )?.querySelector( 'b' ).textContent || document.activeElement.tagName );
	await feld.focus();
	await feld.pressSequentially( 'heynck' );
	await zeilen.first().waitFor();
	const erste = ( await zeilen.first().innerText() ).replace( /\s+/g, ' ' ), farben = await feld.evaluate( ( e ) => [ getComputedStyle( e ).color, getComputedStyle( e ).backgroundColor ] );
	melde( erste.startsWith( 'Jupp Heynckes Spieler, 1964' ) && await zeilen.first().locator( 'b' ).innerHTML() === 'Jupp <i>Heynck</i>es' && farben[ 0 ] !== farben[ 1 ], `${ s }: „heynck“ schlägt Jupp Heynckes vor, das Getippte ist zu lesen (${ erste })` );
	await feld.press( 'ArrowDown' );
	const a = await wer();
	await p.keyboard.press( 'ArrowUp' );
	const c = await wer();
	await p.keyboard.press( 'ArrowUp' );
	const d = await p.evaluate( () => document.activeElement.closest( '.vorschlaege li:last-child' ) !== null );
	await p.keyboard.press( 'Escape' );
	melde( a === 'Jupp Heynckes' && c === 'INPUT' && d && await wer() === 'INPUT' && await zeilen.count() > 0 && ! await zeilen.first().isVisible(), `${ s }: Mit den Pfeiltasten durch die Vorschläge und wieder zurück, Escape schließt` );
	const namen = [];
	for ( const wort of [ 'Matthäus', 'matthaeus', 'matthaus', 'Mathäus' ] ) { await feld.fill( wort ); namen.push( ( await zeilen.first().locator( 'b' ).textContent() ) ); }
	await feld.fill( 'xqzv' );
	melde( namen.every( ( n ) => n === 'Lothar Matthäus' ) && ! await zeilen.first().isVisible(), `${ s }: Umlaute und kleine Tippfehler stören nicht, zu Unsinn kommt nichts (${ namen.join( ', ' ) })` );
	melde( ! anfragen.some( ( u ) => /heynck|matth|xqzv/i.test( u ) && ! /\.webp/.test( u ) ) && anfragen.filter( ( u ) => u.includes( 'dct_vorschlag' ) ).length === 1 && await p.evaluate( () => localStorage.length + sessionStorage.length + document.cookie.length ) === 0, `${ s }: Was jemand tippt, geht nicht an den Server, die Liste kommt einmal` );
	const ziele = {};
	for ( const [ wort, soll ] of Object.entries( { 'Schalke 04': 'Schalke', 'Borussia Dortmund': 'Dortmund', '1. FC Köln': 'Köln', 'Karlsruher SC': 'Karlsruhe', 'ter Steegen': 'Marc-André ter Stegen', terstegen: 'Marc-André ter Stegen', 'Del Haye': 'Karl Del’Haye', Impressum: 'Impressum' } ) ) { await feld.fill( wort ); const da = await zeilen.count() ? await zeilen.first().locator( 'b' ).textContent() : ''; if ( da !== soll ) ziele[ wort ] = da; }
	melde( ! Object.keys( ziele ).length, `${ s }: Volle Vereinsnamen und Namen aus mehreren Teilen führen ans Ziel ${ JSON.stringify( ziele ) }` );
	await feld.fill( 'netzer' );
	await zeilen.first().click();
	await p.waitForURL( /guenter-netzer/ );
	await p.locator( '.menue summary' ).click();
	await p.locator( '.menue .suche input' ).focus();
	await p.locator( '.menue .suche input' ).pressSequentially( 'bayern' );
	await p.locator( '.menue .vorschlag' ).first().waitFor();
	const weg = ! await p.locator( '.menue nav' ).isVisible();
	// Passt nichts mehr, bleibt das Feld trotzdem, wo es ist.
	const oben = () => p.locator( '.menue .suche input' ).evaluate( ( e ) => Math.round( e.getBoundingClientRect().top ) ), vorher = await oben();
	await p.locator( '.menue .suche input' ).fill( 'bayernxqz' );
	const ruhig = vorher === await oben() && await p.locator( '.menue .vorschlaege__alle' ).isVisible() && ! await p.locator( '.menue .vorschlag' ).count();
	melde( ruhig, `${ s }: Das Feld im Menü springt nicht, wenn nichts mehr passt` );
	await p.keyboard.press( 'Escape' );
	const da = await p.locator( '.menue nav' ).isVisible();
	await p.keyboard.press( 'Escape' );
	melde( weg && da && ! await p.locator( '.menue nav' ).isVisible(), `${ s }: Im Handymenü machen die Punkte den Vorschlägen Platz, Escape schließt erst die Vorschläge, dann das Menü` );
	await p.close();
}

for ( const s of liste( 'VERGLEICH' ) ) {
	const p = await seite( { viewport: { width: 390, height: 844 } } );
	await p.goto( BASIS + s, { waitUntil: 'load' } );
	const r = await p.evaluate( () => {
		const f = document.querySelector( '.vergleich__feld' ), i = f.querySelector( 'input' ), k = f.getBoundingClientRect();
		const zeige = ( art, x, y ) => f.dispatchEvent( new PointerEvent( art, { bubbles: true, pointerId: 1, pointerType: 'touch', clientX: x, clientY: y } ) );
		f.setPointerCapture = () => {};
		const wisch = ( dx, dy ) => { const x = k.left + 200, y = k.top + 100; zeige( 'pointerdown', x, y ); for ( let n = 1; n <= 10; n++ ) zeige( 'pointermove', x + dx * n / 10, y + dy * n / 10 ); zeige( 'pointerup', x + dx, y + dy ); return +i.value; };
		const vorher = +i.value;
		return { vorher, schraeg: wisch( 60, 160 ), quer: wisch( -120, 10 ) };
	} );
	melde( r.schraeg === r.vorher, `${ s }: schräges Wischen lässt den Regler stehen (${ r.vorher }, ${ r.schraeg })` );
	melde( Math.abs( r.quer - r.vorher ) > 5, `${ s }: waagerechtes Wischen bewegt ihn (${ r.quer })` );
	await p.close();
}

for ( const s of liste( 'BEITRAG' ) ) {
	const p = await seite( { viewport: { width: 390, height: 844 } } );
	await p.goto( BASIS + s, { waitUntil: 'load' } );
	const zu = await p.locator( '.kommentare__neu' ).count();
	// Die Frage am Ende führt zum Kommentarfeld und klappt es auf.
	const frage = p.locator( '.entry-content a[href="#kommentare"]' );
	if ( zu && await frage.count() ) {
		await frage.first().click();
		await p.waitForTimeout( 400 );
		const r = await p.evaluate( () => { const k = document.querySelector( '#comment' ), o = k.getBoundingClientRect(); return [ document.querySelector( '.kommentare__neu' ).open, document.activeElement === k, o.top > 0 && o.top < innerHeight ]; } );
		melde( r.every( Boolean ), `${ s }: Die Schlussfrage öffnet das Kommentarfeld (${ r })` );
		await p.reload( { waitUntil: 'load' } );
	}
	if ( zu ) {
		await p.click( '.kommentare__neu > summary' );
		await p.fill( '#comment', 'Ein Kommentar ohne Namen' );
		await p.goto( BASIS + '/', { waitUntil: 'load' } );
		await p.goBack( { waitUntil: 'load' } );
		await p.waitForTimeout( 400 );
		const r = await p.evaluate( () => [ document.querySelector( '.kommentare__neu' ).open, document.querySelector( '#comment' ).value ] );
		melde( ! r[1] || r[0], `${ s }: Formular bleibt offen, wenn der Text noch da ist (Text ${ r[1] ? 'da' : 'weg' })` );
	}
	// Wer auf „Antworten“ tippt, schreibt gleich unter dem Kommentar und kommt auch wieder zurück.
	const antwort = p.locator( '.kommentar__antwort a' ).first();
	if ( await antwort.count() ) {
		const wo = () => p.evaluate( () => [ document.querySelector( '#respond' ).parentElement.className.split( ' ' )[ 0 ], document.querySelector( '.comment-reply-title' ).innerText.split( '\n' )[ 0 ].trim(), document.activeElement.id ] );
		const vorher = await wo();
		await antwort.click();
		const offen = await wo();
		await p.click( '#cancel-comment-reply-link' );
		await p.waitForTimeout( 50 );
		const nachher = await wo();
		melde( await antwort.evaluate( ( e ) => e === document.activeElement ), `${ s }: Nach „Doch nicht antworten“ ist der Fokus wieder beim Kommentar` );
		melde( offen[0] === 'kommentar' && / antworten$/.test( offen[1] ) && offen[2] === 'comment' && nachher[0] === vorher[0] && nachher[1] === vorher[1], `${ s }: Antworten öffnet das Formular unter dem Kommentar (${ offen[1] }), Abbrechen stellt es zurück` );
	}
	await p.click( '.menue > summary' );
	melde( await p.evaluate( () => document.querySelector( '.menue' ).open ), `${ s }: Menü geht auf` );
	// Unter dem Finger liegt absichtlich ein Link: Der Tipp soll nur das Menü schließen.
	await p.evaluate( () => { const a = document.createElement( 'a' ); a.href = '/?daneben'; a.id = 'daneben'; a.style = 'position:fixed;left:0;right:0;bottom:0;height:150px;z-index:1'; document.querySelector( 'main' ).append( a ); } );
	await p.mouse.click( 100, 760 );
	await p.waitForTimeout( 150 );
	melde( ! await p.evaluate( () => document.querySelector( '.menue' ).open ) && ! p.url().includes( 'daneben' ), `${ s }: Klick daneben schließt es und öffnet keinen Link` );
	await p.evaluate( () => document.querySelector( '#daneben' ).remove() );
	await p.click( '.menue > summary' );
	await p.keyboard.press( 'Escape' );
	melde( ! await p.evaluate( () => document.querySelector( '.menue' ).open ), `${ s }: Escape schließt es` );
	await p.close();
}
// Die Kopfzeile verschwindet beim Lesen und kommt beim Hochscrollen wieder. In den Geschichten bleibt der Platz dem Spielstand.
for ( const [ s, soll ] of [ ...liste( 'BEITRAG' ).slice( 0, 1 ).map( ( x ) => [ x, true ] ), ...liste( 'SPIELE' ).slice( 0, 1 ).map( ( x ) => [ x, true ] ) ] ) {
	const p = await seite( { viewport: { width: 390, height: 844 } } );
	await p.goto( BASIS + s, { waitUntil: 'load' } );
	const roll = async ( weg, mal ) => { for ( let i = 0; i < mal; i++ ) { await p.evaluate( ( d ) => scrollBy( { top: d, behavior: 'instant' } ), weg ); await p.waitForTimeout( 30 ); } await p.waitForTimeout( 400 ); };
	const da = () => p.evaluate( () => document.querySelector( '.kopf' ).getBoundingClientRect().bottom > 20 );
	await roll( 200, 10 );
	const unten = await da();
	await roll( -50, 4 );
	const hoch = await da();
	await roll( 50, 4 );
	melde( ! unten && hoch === soll && ! await da(), `${ s }: Kopfzeile ${ soll ? 'kommt beim Hochscrollen und geht wieder' : 'bleibt weg' }` );
	await p.close();
}
{
	const p = await seite( { viewport: { width: 1366, height: 768 } } );
	await p.goto( BASIS + '/', { waitUntil: 'load' } );
	await p.click( '.menue > summary' );
	await p.waitForFunction( () => 'search' === document.activeElement?.type, null, { timeout: 3000 } ).catch( () => {} );
	await p.keyboard.type( 'Test' );
	melde( await p.evaluate( () => document.querySelector( '.menue input[type="search"]' ).value ) === 'Test', 'Suche: Nach dem Öffnen kann man gleich tippen' );
	await p.close();
}
// Zeitstrahl: Jahre in der richtigen Folge, bei gleichem Jahr entscheidet der Monat, und nichts klebt aneinander.
{
	const p = await seite( { viewport: { width: 390, height: 844 } } );
	await p.goto( BASIS + '/', { waitUntil: 'load' } );
	const r = await p.evaluate( () => {
		const monate = [ '', 'Jan.', 'Feb.', 'März', 'April', 'Mai', 'Juni', 'Juli', 'Aug.', 'Sept.', 'Okt.', 'Nov.', 'Dez.' ];
		const punkte = [ ...document.querySelectorAll( '.strahl li' ) ].map( ( l ) => [ +l.querySelector( 'span' ).textContent * 100 + Math.max( 0, monate.indexOf( ( l.querySelector( 'small' ) || {} ).textContent || '' ) ), l ] );
		const breit = ( e ) => { const g = document.createRange(); g.selectNodeContents( e ); return g.getBoundingClientRect(); };
		const texte = [ ...document.querySelectorAll( '.strahl span, .strahl small' ) ].map( breit );
		return { folge: punkte.map( ( x ) => x[0] ), eng: texte.some( ( x, i ) => texte.some( ( y, j ) => i !== j && x.top < y.bottom && y.top < x.bottom && x.left < y.left && y.left - x.right < 3 ) ) };
	} );
	melde( r.folge.every( ( x, i ) => ! i || x > r.folge[ i - 1 ] ), `Zeitstrahl in der richtigen Folge (${ r.folge.join( ' ' ) })` );
	melde( ! r.eng, 'Zeitstrahl: Zwischen den Angaben ist Platz' );
	await p.close();
}
// Rettungsrechner: zählen, zurücknehmen, Vorlagen, Adresse. Der Tipp steht hinter dem # und kommt nach dem Neuladen wieder.
for ( const s of liste( 'RECHNER' ) ) {
	for ( const [ w, h ] of [ [ 390, 844 ], [ 1366, 768 ] ] ) {
		const p = await seite( { viewport: { width: w, height: h } } );
		await p.goto( BASIS + s, { waitUntil: 'load' } );
		const lies = () => p.evaluate( () => ( { punkte: +document.querySelector( '.rechner output b' ).textContent, basis: +document.querySelector( '.rechner__innen' ).dataset.punkte, text: document.querySelector( '.rechner__urteil' ).textContent, drin: document.querySelectorAll( '.grenze .ist-drin' ).length, alle: document.querySelectorAll( '.grenze i' ).length, spiele: document.querySelectorAll( '.tipps li' ).length, daheim: document.querySelectorAll( '.tipps li[data-heim]' ).length, hash: location.hash } ) );
		const knopf = ( n, k ) => p.locator( '.tipps li' ).nth( n ).locator( '.ist-' + k );
		const a = await lies();
		await knopf( 0, 's' ).click();
		await knopf( 1, 'u' ).click();
		const e = await lies();
		melde( e.punkte === a.basis + 4 && e.hash.endsWith( 'SU' + '-'.repeat( a.spiele - 2 ) ), `${ s } ${ w }: Sieg und Unentschieden geben 4 Punkte (${ a.basis }, ${ e.punkte })` );
		await knopf( 0, 's' ).click();
		melde( ( await lies() ).punkte === a.basis + 1, `${ s } ${ w }: Zweiter Klick nimmt den Tipp zurück` );
		await p.locator( '[data-leer]' ).click();
		await p.locator( '.rechner__vorlagen [data-heim]' ).click();
		const d = await lies();
		melde( d.punkte === a.basis + 3 * a.daheim && ! await p.evaluate( () => document.querySelector( '[data-teilen]' ).hidden ), `${ s } ${ w }: Alle Heimspiele gewonnen (${ d.punkte })` );
		const abstieg = async () => { await p.waitForFunction( () => ! document.querySelector( '.rechner__prognose .ist-dran' ), null, { timeout: 20000 } ); return p.textContent( '.rechner__prognose b' ); };
		const mitPrognose = await p.locator( '.tipps li[data-heim][data-spiel]' ).count() > 0, daheim = mitPrognose ? await abstieg() : '';
		await p.locator( '[data-folge]' ).first().click();
		const v = await lies();
		const zahl = v.text.includes( 'allen' ) ? v.alle : v.text.includes( 'keiner' ) || v.text.includes( 'nie' ) ? 0 : v.text.includes( 'einer von' ) ? 1 : +/in (\d+) von/.exec( v.text )[ 1 ];
		melde( zahl === v.drin && ! v.hash.includes( '-' ), `${ s } ${ w }: Satz und Bild nennen dieselbe Zahl (${ v.text })` );
		await p.goto( 'about:blank' );
		await p.goto( BASIS + s + v.hash, { waitUntil: 'load' } );
		melde( ( await lies() ).punkte === v.punkte, `${ s } ${ w }: Der geteilte Link zeigt denselben Tipp` );
		await p.locator( '[data-leer]' ).click();
		const l = await lies();
		melde( l.punkte === a.basis && l.hash === '', `${ s } ${ w }: Leeren setzt alles zurück` );
		if ( mitPrognose ) melde( +daheim.replace( /\D/g, '' ) < +( await abstieg() ), `${ s } ${ w }: Mit Heimsiegen sinkt der Abstieg von ${ await abstieg() } auf ${ daheim }` );
		await p.locator( '.tipps input' ).first().focus();
		await p.keyboard.press( 'Space' );
		await p.keyboard.press( 'ArrowRight' );
		melde( ( await lies() ).punkte === a.basis + 1, `${ s } ${ w }: Mit der Tastatur bedienbar` );
		if ( w < 500 ) {
			await p.locator( '.tipps li' ).last().scrollIntoViewIfNeeded();
			melde( await p.evaluate( () => { const k = document.querySelector( '.rechner__stand' ).getBoundingClientRect(); return k.top >= -1 && k.bottom < innerHeight / 3; } ), `${ s } ${ w }: Die Punktzahl bleibt beim Scrollen stehen` );
		}
		await p.close();
	}
}
// Rettungsrechner nach einer Spielverlegung: Das erste offene Spiel trägt eine spätere Spieltagsnummer. Der Link muss trotzdem stimmen.
for ( const s of liste( 'RECHNER' ) ) {
	const p = await seite( { viewport: { width: 390, height: 844 } } );
	let erste = 0;
	await p.route( ( u ) => u.pathname + u.search === s, async ( r ) => {
		const a = await ( r.fetch ? r.fetch() : r.request().frame().page().request.fetch( r.request().url() ) ), html = await a.text();
		erste = +/data-tag="(\d+)"/.exec( html )[ 1 ];
		await r.fulfill( { response: a, body: html.replace( `data-tag="${ erste }"`, `data-tag="${ erste + 3 }"` ).replace( new RegExp( `(data-tag="${ erste + 3 }"[\\s\\S]*?)data-tag="${ erste + 3 }"` ), `$1data-tag="${ erste }"` ) } );
	} );
	await p.goto( BASIS + s, { waitUntil: 'load' } );
	const lies = () => p.evaluate( () => [ ...document.querySelectorAll( '.tipps li' ) ].map( ( l ) => l.dataset.tag + ( l.querySelector( ':checked' )?.value || '-' ) ).join( ' ' ) );
	await p.locator( '.tipps li' ).nth( 0 ).locator( '.ist-s' ).click();
	await p.locator( '.tipps li' ).nth( 1 ).locator( '.ist-u' ).click();
	const vor = await lies(), hash = await p.evaluate( () => location.hash );
	await p.goto( 'about:blank' );
	await p.goto( BASIS + s + hash, { waitUntil: 'load' } );
	melde( vor.startsWith( `${ erste + 3 }S ${ erste + 1 }U` ) && await lies() === vor && hash.startsWith( `#${ erste }-U-S` ), `${ s }: Der Link stimmt auch nach einer Verlegung (${ hash })` );
	await p.close();
}
// Saison: Auswahl der Vergleichssaison
for ( const s of liste( 'SAISON' ) ) {
	const p = await seite( { viewport: { width: 390, height: 844 } } );
	await p.goto( BASIS + s, { waitUntil: 'load' } );
	if ( await p.locator( '.tabellenwahl' ).count() ) {
		await p.click( '.tabellenwahl [data-art="heim"]' );
		const t = await p.evaluate( () => [ [ ...document.querySelectorAll( '[data-tabelle]' ) ].filter( ( d ) => d.checkVisibility() ).map( ( d ) => d.dataset.tabelle ).join(), document.querySelectorAll( '.tabellenwahl [aria-pressed="true"]' ).length, document.querySelectorAll( '[data-tabelle="heim"] tbody tr' ).length ] );
		melde( t[ 0 ] === 'heim' && t[ 1 ] === 1 && t[ 2 ] >= 18, `${ s }: Tabelle umschalten (${ t.join( ', ' ) })` );
	}
	if ( await p.locator( '#damals-jahr' ).count() ) {
		await p.selectOption( '#damals-jahr', '2014' );
		const r = await p.evaluate( () => [ document.querySelector( '.ist-gewaehlt' ).dataset.jahr, document.querySelector( '.kurve-ende b' ).textContent, document.querySelector( '.damals__satz' ).textContent ] );
		melde( r[ 0 ] === '2014' && r[ 1 ] === '66' && r[ 2 ].includes( 'Platz 3' ), `${ s }: Vergleich mit 2014/15 (${ r.join( ', ' ) })` );
		await p.click( '.damals__kurz [data-jahr="1969"]' );
		const m = await p.evaluate( () => [ document.querySelector( '#damals-jahr' ).value, document.querySelector( '.damals__satz' ).textContent, document.querySelectorAll( '.damals__kurz [aria-pressed="true"]' ).length ] );
		melde( m[ 0 ] === '1969' && m[ 1 ].includes( 'Deutscher Meister' ) && m[ 2 ] === 1, `${ s }: Kurzwahl erster Titel (${ m.join( ', ' ) })` );
		await p.click( '.damals [data-bild]' );
		await p.waitForSelector( 'dialog[open] img', { timeout: 8000 } );
		melde( await p.evaluate( () => document.querySelector( 'dialog[open] img' ).naturalHeight === 1350 ), `${ s }: Vergleich als Bild` );
		await p.click( 'dialog [data-zu]' );
	} else melde( false, `${ s }: Saisonvergleich fehlt` );
	await p.close();
}
// Quiz: einmal alles richtig, einmal alles falsch, und die Antworten der letzten Runde sind danach wieder offen.
for ( const s of liste( 'QUIZ' ) ) {
	const p = await seite( { viewport: { width: 360, height: 640 } } );
	await p.goto( BASIS + s, { waitUntil: 'load' } );
	const n = await p.locator( '.frage' ).count();
	const runde = async ( gut ) => {
		for ( let i = 0; i < n; i++ ) {
			await p.locator( '.frage:not([hidden]) .frage__antworten button' + ( gut ? '[data-richtig]' : ':not([data-richtig]) >> nth=0' ) ).click();
			const da = await p.evaluate( () => [ document.querySelector( '.frage:not([hidden]) .frage__dazu p' ).offsetHeight > 0, document.activeElement === document.querySelector( '.quiz__weiter button' ) ] );
			if ( ! da[ 0 ] || ! da[ 1 ] ) melde( false, `${ s }: Auflösung ${ i + 1 } (${ da })` );
			if ( ! await p.waitForFunction( () => document.querySelector( '.quiz__weiter' ).getBoundingClientRect().bottom <= innerHeight + 1, null, { timeout: 2500 } ).then( () => true, () => false ) ) melde( false, `${ s }: Knopf nach Frage ${ i + 1 } nicht im Bild` );
			await p.locator( '.quiz__weiter button' ).click();
		}
		return p.locator( '.quiz__ende h2' ).textContent();
	};
	await p.locator( '.frage:not([hidden]) .frage__antworten button:not([data-richtig]) >> nth=0' ).click();
	const ansage = await p.evaluate( () => document.getElementById( document.querySelector( '.quiz__weiter button' ).getAttribute( 'aria-describedby' ) ).textContent );
	melde( ansage.startsWith( 'Falsch, richtig ist: ' ) && ansage.endsWith( 'Es steht 0:1.' ), `${ s }: Beim Vorlesen sagt der Knopf, ob es stimmte (${ ansage })` );
	await p.reload( { waitUntil: 'load' } );
	await p.evaluate( () => history.replaceState( null, '' ) );
	await p.reload( { waitUntil: 'load' } );
	const a = await runde( true );
	await p.locator( '[data-nochmal]' ).click();
	const v = await runde( false );
	// Wer nach drei Antworten eine Geschichte liest und zurückkommt, macht bei der vierten Frage weiter.
	await p.locator( '[data-nochmal]' ).click();
	const bis = Math.min( 3, await p.locator( '.frage' ).count() - 1 );
	for ( let i = 0; i < bis; i++ ) { await p.locator( '.frage:not([hidden]) .frage__antworten button' + ( i ? '[data-richtig]' : ':not([data-richtig]) >> nth=0' ) ).click(); await p.locator( '.quiz__weiter button' ).click(); }
	await p.goto( BASIS + '/', { waitUntil: 'load' } );
	await p.goBack( { waitUntil: 'load' } );
	const zurueck = await p.evaluate( () => [ document.querySelector( '.quiz__stand .tore' ).textContent, [ ...document.querySelectorAll( '.frage' ) ].findIndex( ( f ) => ! f.hidden ) ].join() );
	melde( zurueck === `${ bis - 1 }:1,${ bis }`, `${ s }: Nach dem Zurückgehen geht es weiter (${ zurueck })` );
	melde( n > 0 && a === `${ n }:0 gewonnen` && v === `0:${ n } verloren`, `${ s }: ${ n } Fragen, ${ a }, ${ v }` );
	await p.close();
}
// Geburtstag: bekannte Tage, falsche Eingaben, Regler. Das Datum darf in keiner Anfrage und nicht in der Adresse stehen.
for ( const s of liste( 'GEBURT' ) ) {
	const p = await seite( { viewport: { width: 390, height: 844 } } );
	const anfragen = [];
	p.on( 'request', ( r ) => anfragen.push( r.url() + ( r.postData() || '' ) ) );
	await p.goto( BASIS + s, { waitUntil: 'load' } );
	const frage = async ( t, m, j ) => {
		for ( const [ id, w ] of [ [ 'tag', t ], [ 'monat', m ], [ 'jahr', j ] ] ) await p.fill( '#g-' + id, w );
		await p.click( '.geburt__form button' );
		await p.waitForTimeout( 350 );
		return p.evaluate( () => ( { fehler: document.querySelector( '.geburt__fehler' ).textContent, zahl: document.querySelector( '.geburt__zahl' ).textContent, titel: document.querySelector( '.geburt__ergebnis h2' ).textContent, text: document.querySelector( '.geburt__ergebnis' ).textContent, da: ! document.querySelector( '.geburt__ergebnis' ).hidden } ) );
	};
	const leer = await frage( '30', '2', '1980' );
	melde( leer.fehler === 'Dieses Datum gibt es nicht.' && ! leer.da, `${ s }: Den 30. Februar gibt es nicht` );
	melde( await p.locator( '.geburt__form [aria-invalid="true"][aria-describedby~="g-fehler"]' ).count() === 3, `${ s }: Der Fehler hängt an den Feldern` );
	for ( const [ d, zahl, titel, text ] of [
		[ '29.4.1978', '2', 'letzte Spieltag', '12:0 zu Hause gegen Dortmund' ],
		[ '6.1.1996', '4', 'Januar 1996', 'Bernd Krauss' ],
		[ '21.5.1977', '1', 'Deutscher Meister', '2:2 auswärts gegen Bayern' ],
		[ '5.10.1999', '13', 'zweiten Liga', 'Ein großer Titel war seitdem nicht dabei' ],
		[ '15.7.1990', '15', 'Sommerpause', 'noch nie in der Liga gespielt' ],
		[ '12.3.1957', '', 'noch nicht in der Bundesliga', 'acht Jahre' ],
		[ '24.6.1995', '5', 'war die Bundesliga schon vorbei. Gladbach war Fünfter', 'Gladbach wurde Pokalsieger' ],
		[ '25.6.1995', '5', 'Sommerpause', 'noch nie in der Liga gespielt' ],
		[ '31.7.1999', '18', 'hatte die zweite Liga für Gladbach noch nicht begonnen', 'DFB-Pokal' ],
		[ '25.5.1977', '1', 'schon vorbei. Gladbach war Deutscher Meister', 'in Rom' ],
		[ '25.5.2011', '16', 'schon vorbei. Gladbach war Sechzehnter', '1:1 auswärts gegen BochumRelegation, Rückspiel' ],
		[ '23.5.2011', '16', 'schon vorbei. Gladbach war Sechzehnter', '1:0 zu Hause gegen BochumRelegation, Hinspiel' ],
		[ '20.4.1975', '1', 'stand Gladbach', '1:0 zu Hause gegen KölnUEFA-Cup, Halbfinale, 22.\u00a0April 1975' ],
		[ '24.6.1995', '5', 'schon vorbei', '3:0 gegen WolfsburgDFB-Pokal, Finale in Berlin, 24.\u00a0Juni 1995. Gladbachs Tore: Dahlin' ],
		[ '20.10.1971', '4', 'stand Gladbach', '7:1 zu Hause gegen Inter MailandEuropapokal der Landesmeister, Achtelfinale, später nicht gewertet' ],
		[ '12.3.1985', '4', 'stand Gladbach', '-\u2060mal in der Liga' ],
	] ) {
		const r = await frage( ...d.split( '.' ) );
		melde( r.da && r.zahl === zahl && r.titel.includes( titel ) && r.text.includes( text ), `${ s }: ${ d }, ${ r.titel }` );
	}
	// Gesichter und Wege: Am 10. Januar 1972 führt jedes Spiel zu seiner Seite, der Trainer auch, und fünf Gladbacher haben Geburtstag. Die Porträts
	// kommen alle aus einem Bogen, denn einzelne Abrufe verrieten dem Server den Tag.
	await frage( '10', '1', '1972' );
	await p.waitForTimeout( 900 );
	const wege = await p.evaluate( () => ( {
		ziele: [ ...document.querySelectorAll( '.geburt__spiele dl > div:not(.geburt__leute) a' ) ].map( ( a ) => a.pathname ),
		leute: document.querySelectorAll( '.geburt__leute p' ).length, kacheln: document.querySelectorAll( '.geburt__spiele .gesicht' ).length,
		soll: document.querySelectorAll( '.geburt__spiele [data-stelle]' ).length, bilder: [ ...document.querySelectorAll( '.geburt__spiele [data-stelle]' ) ].filter( ( g ) => g.style.backgroundImage.includes( 'gesichter' ) && ! g.textContent ).length,
	} ) );
	melde( ( ! wege.ziele.length || wege.ziele.join().startsWith( '/saison/1971-72/pokal-gladbach-leverkusen/,/saison/1971-72/gladbach-kaiserslautern/' ) ) && ( ! wege.leute || wege.kacheln === wege.leute + 1 ) && wege.bilder === wege.soll, `${ s }: Spiele verlinkt, ${ wege.bilder } Porträts, ${ wege.kacheln - wege.bilder } Buchstaben (${ wege.ziele.join( ' ' ) })` );
	melde( ! anfragen.some( ( u ) => /-160\.webp/.test( u ) ) && anfragen.filter( ( u ) => u.includes( 'gesichter.webp' ) ).length <= 1, `${ s }: Die Porträts kommen in einem einzigen Bild, der Tag bleibt geheim` );
	// Das Feld springt von selbst weiter. Wer trotzdem Tab drückt, landet nicht ein Feld zu weit.
	for ( const id of [ 'tag', 'monat', 'jahr' ] ) await p.fill( '#g-' + id, '' );
	await p.focus( '#g-tag' );
	for ( const t of [ '1', '2', 'Tab', '0', '5', 'Tab', '1', '9', '7', '4', 'Enter' ] ) await p.keyboard.press( t );
	await p.waitForTimeout( 350 );
	melde( await p.evaluate( () => [ 'tag', 'monat', 'jahr' ].map( ( i ) => document.querySelector( '#g-' + i ).value ).join( '.' ) + document.querySelector( '.geburt__fehler' ).textContent ) === '12.05.1974', `${ s }: Datum mit der Tabulatortaste eintippen` );
	melde( ! anfragen.some( ( u ) => /1978|1957|1995-?06/.test( u ) ) && ! p.url().includes( '19' ), `${ s }: Das Datum verlässt den Browser nicht` );
	await p.locator( '.profil input' ).focus();
	await p.keyboard.press( 'Home' );
	melde( await p.evaluate( () => document.querySelector( '.profil__karte b' ).textContent ) === '1965/66', `${ s }: Regler springt mit der Tastatur auf 1965/66` );
	await p.close();
}
// Geburtstag, wenn die Saison noch nicht im Archiv steht oder gerade zu Ende ist
for ( const s of liste( 'GEBURT' ) ) {
	for ( const [ was, um, titel, zahl ] of [
		[ 'ohne aktuelle Saison', ( x ) => { x.zeiten = x.zeiten.filter( ( z ) => z[ 0 ] < 2026 ); x.start = 99999999; x.laufend = []; }, 'fehlt uns gerade der Tabellenplatz', '' ],
		[ 'nach dem letzten Spieltag', ( x ) => { x.zeiten.at( -1 )[ 10 ] = false; }, 'Gladbach wurde am Ende ', null ],
	] ) {
		const p = await seite( { viewport: { width: 390, height: 844 } } );
		await p.route( ( u ) => u.pathname + u.search === s, async ( r ) => {
			const a = await ( r.fetch ? r.fetch() : r.request().frame().page().request.fetch( r.request().url() ) ), html = await a.text();
			await r.fulfill( { response: a, body: html.replace( /(id="g-extra">)([\s\S]*?)(<\/script>)/, ( _, v, d, n ) => { const x = JSON.parse( d ); um( x ); return v + JSON.stringify( x ) + n; } ) } );
		} );
		await p.goto( BASIS + s, { waitUntil: 'load' } );
		for ( const [ id, w ] of [ [ 'tag', '10' ], [ 'monat', '10' ], [ 'jahr', '2026' ] ] ) await p.fill( '#g-' + id, w );
		await p.click( '.geburt__form button' );
		await p.waitForSelector( '.geburt__ergebnis:not([hidden])', { timeout: 20000 } ).catch( () => {} );
		const r = await p.evaluate( () => [ document.querySelector( '.geburt__ergebnis h2' ).textContent, document.querySelector( '.geburt__zahl' ).textContent ] );
		melde( r[ 0 ].includes( titel ) && ( zahl === null ? /^\d+$/.test( r[ 1 ] ) : r[ 1 ] === zahl ), `${ s }: ${ was } (${ r[ 0 ] })` );
		await p.close();
	}
}
// Spielarchiv: Ergebnis antippen, filtern, Adresse, aufheben. Das Feld muss immer so viele Spiele zählen wie der Titel.
for ( const s of liste( 'ARCHIV' ) ) {
	const p = await seite( { viewport: { width: 390, height: 844 } } );
	await p.goto( BASIS + s, { waitUntil: 'load' } );
	const lies = () => p.evaluate( () => ( { titel: document.querySelector( '.archiv__titel' ).textContent, kopf: document.querySelector( '.archiv__liste h2' ).textContent, zeilen: document.querySelectorAll( '.archiv__liste li' ).length, erste: document.querySelector( '.archiv__liste li' )?.textContent || '', summe: [ ...document.querySelectorAll( '.ergebnisse button' ) ].reduce( ( a, k ) => a + ( +k.textContent || 0 ), 0 ), hash: location.hash } ) );
	const tipp = async ( e ) => { await p.locator( `[data-e="${ e }"]` ).click(); await p.waitForFunction( ( x ) => document.querySelector( `[data-e="${ x }"]` ).getAttribute( 'aria-pressed' ) === 'true', e ); };
	await tipp( '8:0' );
	const a = await lies();
	melde( a.kopf === 'Acht und mehr zu 0 gab es viermal' && a.zeilen === 4, `${ s }: ${ a.kopf }` );
	await p.locator( '.archiv__mehr [data-leer]' ).click();
	await p.selectOption( '#a-gegner', 'Bayern' );
	await p.selectOption( '#a-zeit', '1970' );
	await p.locator( '.archiv__filter fieldset label' ).nth( 1 ).click();
	await p.waitForFunction( () => document.querySelector( '.archiv__titel' ).textContent.startsWith( '10 ' ) );
	const f = await lies();
	const q = await seite( { viewport: { width: 390, height: 844 } } );
	await q.goto( BASIS + s + '#ergebnis=12-0', { waitUntil: 'load' } );
	const zwoelf = await q.waitForFunction( () => document.querySelectorAll( '.archiv__liste li' ).length === 1 && document.querySelector( '.archiv__liste h2' ).getBoundingClientRect().top < innerHeight && document.querySelector( '.archiv__liste h2' ).textContent, null, { timeout: 5000 } ).then( ( h ) => h.jsonValue(), () => '' );
	melde( zwoelf === '12:0 gab es einmal', `${ s }: Der Link zum 12:0 führt zu diesem Spiel (${ zwoelf })` );
	await q.close();
	melde( f.titel === '10 Spiele gegen Bayern, 6 Siege' && f.summe === 10 && f.zeilen === 10, `${ s }: ${ f.titel }` );
	await tipp( '5:0' );
	const e = await lies();
	await p.goto( 'about:blank' );
	await p.goto( BASIS + s + e.hash, { waitUntil: 'load' } );
	await p.waitForFunction( () => document.querySelector( '.archiv__liste h2' ).textContent.includes( 'einmal' ) );
	const g = await lies();
	melde( g.erste.includes( '18. Mai 1974' ) && g.zeilen === 1, `${ s }: Der geteilte Link zeigt dieselbe Auswahl (${ e.hash })` );
	await p.locator( '.archiv__mehr [data-leer]' ).click();
	const z = await lies();
	melde( ! z.hash && z.zeilen === 8 && z.summe > 2000, `${ s }: Aufheben zeigt wieder alles` );
	melde( await p.evaluate( () => document.activeElement?.classList.contains( 'archiv__titel' ) ), `${ s }: Der Fokus steht danach auf der Überschrift` );
	await p.selectOption( '#a-gegner', 'Duisburg' );
	await p.waitForFunction( () => document.querySelector( '.archiv__titel' ).textContent.includes( 'Duisburg' ) );
	const du = await p.evaluate( () => [ document.querySelector( '#a-gegner' ).selectedOptions[ 0 ].text, document.querySelector( '.archiv__titel' ).textContent, [ ...document.querySelectorAll( '.bilanzen li' ) ].find( ( l ) => l.textContent.startsWith( 'Duisburg' ) ).querySelector( 'small' ).textContent ] );
	const zahlen = [ /\((\d+)\)/, /^(\d+)/, /von\s(\d+)/ ].map( ( r, i ) => r.exec( du[ i ] )[ 1 ] );
	melde( new Set( zahlen ).size === 1, `${ s }: Duisburg zählt überall gleich viele Spiele (${ zahlen.join( ', ' ) })` );
	await p.close();
}
// Alle Spielzeiten: Jede Kachel führt weiter, die Einzelseite zeigt zum Regler immer das passende Spiel.
for ( const s of liste( 'ZEITEN' ) ) {
	const p = await seite( { viewport: { width: 390, height: 844 } } );
	await p.goto( BASIS + s, { waitUntil: 'load' } );
	const k = await p.evaluate( () => [ ...document.querySelectorAll( '.zeiten__raster li a' ) ].map( ( a ) => a.href ) );
	melde( k.length >= 61 && new Set( k ).size === k.length, `${ s }: ${ k.length } Kacheln mit eigenem Ziel` );
	await p.goto( k.find( ( u ) => u.includes( '1970-71' ) ), { waitUntil: 'load' } );
	const lies = () => p.evaluate( () => { const q = ( x ) => document.querySelector( x ).textContent; return { nummer: q( '[data-nummer]' ), text: q( '.lauf__ergebnis' ) + ' ' + q( '[data-text]' ), platz: q( '.lauf__karte [data-platz]' ), da: [ ...document.querySelectorAll( '.lauf__tore i' ) ].findIndex( ( i ) => i.classList.contains( 'ist-da' ) ) }; } );
	const an = await lies();
	await p.locator( '.lauf input' ).focus();
	await p.keyboard.press( 'End' );
	const ende = await lies();
	await p.keyboard.press( 'Home' );
	const los = await lies();
	melde( an.da > 0 && ende.nummer === '34. Spiel' && ende.da === 33 && ende.text.includes( '4:1 bei Frankfurt' ) && /5\.\sJuni\s1971/.test( ende.text ) && ende.platz === 'Danach Platz 1', `${ s }: Letztes Spiel 1970/71 (${ ende.text.slice( 0, 60 ) })` );
	melde( los.nummer === '1. Spiel' && los.da === 0 && los.text !== ende.text, `${ s }: Regler springt an den Anfang (${ los.text.slice( 0, 50 ) })` );
	await p.click( '.blaettern .weiter' );
	await p.waitForLoadState( 'load' );
	melde( /Saison\s1971\/72$/.test( ( await p.locator( 'h1' ).textContent() ).trim() ), `${ s }: Weiterblättern zur nächsten Spielzeit` );
	// Seit 2009 stehen über der Liste die Minuten in Führung. Der Regler darf sie nicht für Spiele halten.
	await p.goto( k.find( ( u ) => u.includes( '2019-20' ) ), { waitUntil: 'load' } );
	const roh = await p.evaluate( async () => { const d = new DOMParser().parseFromString( await ( await fetch( location.href ) ).text(), 'text/html' ); return d.querySelector( '.lauf__ergebnis' ).textContent; } ), neu = await lies();
	melde( neu.text.startsWith( roh ) && neu.text.includes( '5:1 gegen Augsburg' ) && neu.nummer === '7. Spiel', `${ s }: 2019/20 steht neben der Kurve das richtige Spiel (${ neu.nummer }, ${ neu.text.slice( 0, 40 ) })` );
	await p.goto( k.find( ( u ) => u.includes( '1971-72' ) ), { waitUntil: 'load' } );
	const falsch = await p.goto( p.url().replace( '1971-72', '1971-73' ), { waitUntil: 'load' } );
	melde( falsch.status() === 404 || ( await p.locator( 'h1' ).textContent() ) !== '1971/73', `${ s }: Eine Spielzeit, die es nicht gibt, zeigt keine Zahlen` );
	await p.close();
}
// Jedes Spiel: Der Text verändert das Bild, am Ende kann man suchen, ein Kästchen antippen und mit den Pfeiltasten blättern.
for ( const s of liste( 'JEDES' ) ) {
	for ( const [ w, h ] of [ [ 390, 844 ], [ 1366, 768 ] ] ) {
		const p = await seite( { viewport: { width: w, height: h }, reducedMotion: 'reduce' } );
		await p.goto( BASIS + s, { waitUntil: 'load' } );
		await p.waitForSelector( '.jedes.ist-bereit' );
		const zu = ( i ) => p.evaluate( async ( i ) => {
			const e = [ ...document.querySelectorAll( '.jedes__schritt' ) ].at( i );
			scrollBy( { top: e.getBoundingClientRect().top - innerHeight * .55, behavior: 'instant' } );
			await new Promise( ( f ) => setTimeout( f, 120 ) );
			return [ e.classList.contains( 'ist-dran' ), document.querySelector( '.jedes' ).dataset.ordnung || 'zeit', [ ...document.querySelectorAll( '.jedes__jahr--hell' ) ].map( ( x ) => x.textContent ).join( ' ' ), document.querySelector( '.jedes__fahne' ).hidden ? '' : document.querySelector( '.jedes__fahne' ).textContent ].join( ' | ' );
		}, i );
		const gezeigt = [];
		for ( let i = 0; i < await p.locator( '.jedes__schritt' ).count(); i++ ) gezeigt.push( await zu( i ) );
		melde( gezeigt.length > 8 && gezeigt.every( ( x ) => x.startsWith( 'true' ) ) && gezeigt[ 0 ].endsWith( '1:1' ) && gezeigt.some( ( x ) => x.includes( '| 1977 | 12:0' ) ) && gezeigt.some( ( x ) => x.includes( '| ort' ) ) && gezeigt.some( ( x ) => x.includes( '| ergebnis | 1969 1998' ) ), `${ s } ${ w }: ${ gezeigt.length } Schritte verändern das Bild` );
		await p.selectOption( '#j-gegner', 'Köln' );
		await p.selectOption( '#j-trainer', 'Hennes Weisweiler' );
		const satz = await p.textContent( '.jedes__summe' );
		melde( /20 Ligaspiele gegen Köln unter Hennes Weisweiler: 12\sSiege, 4\sRemis, 4\sNiederlagen/.test( satz ), `${ s } ${ w }: Suche rechnet (${ satz })` );
		await p.selectOption( '#j-gegner', '' );
		await p.selectOption( '#j-trainer', '' );
		const k = await p.locator( '.jedes__feld canvas' ).boundingBox();
		/* 1977/78 ist die 13. Zeile, davor liegt eine Lücke vor 1970. */
		const hoch = await p.evaluate( () => { const j = [ ...document.querySelectorAll( '.jedes__jahr[data-jahr]' ) ].find( ( e ) => e.dataset.jahr === '1970' ); return ( 5.7 + .4 ) / ( parseFloat( j.style.top ) / 100 ); } );
		await p.mouse.click( k.x + 33.43 / 38.5 * k.width, k.y + 13.1 / hoch * k.height );
		const spiel = await p.textContent( '.jedes__zeile' );
		melde( /^12:0 zu Hause gegen Dortmund, 29\.\sApril\s1978/.test( spiel ), `${ s } ${ w }: Antippen nennt das Spiel (${ spiel.slice( 0, 50 ) })` );
		await p.focus( '.jedes__feld canvas' );
		await p.keyboard.press( 'ArrowRight' );
		await p.keyboard.press( 'ArrowLeft' );
		await p.keyboard.press( 'Home' );
		const erstes = await p.getAttribute( '.jedes__feld canvas', 'aria-valuetext' );
		melde( /August\s1977/.test( erstes ), `${ s } ${ w }: Pfeiltasten blättern (${ erstes })` );
		await p.close();
	}
	const ohne = await seite( { viewport: { width: 390, height: 844 }, javaScriptEnabled: false } );
	await ohne.goto( BASIS + s, { waitUntil: 'load' } );
	melde( await ohne.locator( '.jedes__feld svg path' ).count() === 3 && ! await ohne.locator( '.jedes__wahl' ).isVisible(), `${ s }: Ohne JavaScript steht das Bild auch da` );
	await ohne.close();
}
// Minute für Minute: Regler, Knöpfe, Adresse, lange Liste und die Minuten, auf die Gladbach am längsten wartet.
for ( const s of liste( 'MINUTEN' ) ) {
	for ( const [ w, h ] of [ [ 390, 844 ], [ 1366, 768 ] ] ) {
		const p = await seite( { viewport: { width: w, height: h }, reducedMotion: 'reduce' } );
		await p.goto( BASIS + s, { waitUntil: 'load' } );
		await p.waitForSelector( '.torzeit__uhr button:not([hidden])' );
		const lies = () => p.evaluate( () => { const t = ( q ) => document.querySelector( '.torzeit ' + q ).textContent.trim(); return { uhr: t( '[data-minute]' ), satz: t( '[data-satz]' ), titel: t( '[data-titel]' ), wert: document.querySelector( '.torzeit input' ).value, zeilen: document.querySelectorAll( '.torzeit__liste li' ).length, hell: [ ...document.querySelectorAll( '.torzeit__saeulen i' ) ].findIndex( ( e ) => e.classList.contains( 'ist-da' ) ) + 1 }; } );
		const eins = ( a, m ) => a.uhr === m + '.' && a.wert === String( m ) && a.hell === m && a.titel === `Alle Tore in der ${ m }. Minute`;
		await p.focus( '.torzeit input' );
		await p.keyboard.press( 'End' );
		const ende = await lies();
		melde( eins( ende, 90 ) && /^\d+ Tore, das letzte/.test( ende.satz ) && ende.zeilen === 12, `${ s } ${ w }: Regler bis ans Ende (${ ende.satz })` );
		await p.click( '[data-mehr]' );
		const alle = await lies();
		melde( alle.zeilen === parseInt( ende.satz, 10 ) && ! await p.locator( '[data-mehr]' ).isVisible() && await p.evaluate( () => !! document.activeElement.closest( '.torzeit__liste li' ) ), `${ s } ${ w }: Alle ${ alle.zeilen } Tore stehen da, der Fokus ist in der Liste` );
		const zu = await p.getAttribute( '[data-schritt="1"]', 'aria-disabled' ) === 'true';
		await p.click( '[data-schritt="-1"]' );
		melde( zu && eins( await lies(), 89 ), `${ s } ${ w }: Knopf geht eine Minute zurück, nach 90 geht es nicht weiter` );
		const warten = p.locator( '.torzeit__warten button' ).first(), m = parseInt( await warten.textContent(), 10 );
		await warten.click();
		await p.waitForFunction( ( m ) => location.hash === `#${ m }`, m );
		melde( eins( await lies(), m ), `${ s } ${ w }: Die ${ m }. Minute aus der Warteliste stellt die Uhr` );
		await p.goto( 'about:blank' );
		await p.goto( BASIS + s + '#87', { waitUntil: 'load' } );
		melde( eins( await lies(), 87 ), `${ s } ${ w }: Adresse mit Minute` );
		await p.close();
	}
	const ohne = await seite( { viewport: { width: 390, height: 844 }, javaScriptEnabled: false } );
	await ohne.goto( BASIS + s, { waitUntil: 'load' } );
	melde( await ohne.locator( '.torzeit__saeulen i' ).count() === 90 && await ohne.locator( '.torzeit__liste li' ).count() === 12 && ! await ohne.locator( '.torzeit__uhr button' ).first().isVisible() && ! await ohne.locator( '[data-mehr]' ).isVisible(), `${ s }: Ohne JavaScript bleiben Bild und Liste, ohne tote Knöpfe` );
	await ohne.close();
}
// Das Sammelalbum zuerst, danach die Geburtsorte. Vom Punkt: Tipp auf einen Ball, Auswahl, Knöpfe und Adresse zeigen immer denselben Elfmeter, und es leuchten genau die Bälle des Schützen.
for ( const s of liste( 'SAMMEL' ) ) {
	for ( const [ w, h ] of [ [ 390, 844 ], [ 1366, 768 ] ] ) {
		const p = await seite( { viewport: { width: w, height: h }, reducedMotion: 'reduce' } );
		await p.goto( BASIS + s, { waitUntil: 'load' } );
		const lies = () => p.evaluate( () => { const z = ( q ) => [ ...document.querySelectorAll( '.sammel__seite > ul > ' + q ) ].filter( ( x ) => x.getClientRects().length ).length; return { da: z( '.ist-da' ), leer: z( 'li:not(.ist-da)' ), an: [ ...document.querySelectorAll( '[data-zeig]' ) ].map( ( k ) => k.getAttribute( 'aria-pressed' ) ).join(), soll: [ ...document.querySelectorAll( '[data-zeig]' ) ].map( ( k ) => parseInt( k.textContent.replace( /\D/g, '' ), 10 ) ) }; } );
		const alle = await lies();
		melde( alle.da === alle.soll[ 1 ] && alle.leer === alle.soll[ 2 ] && alle.da + alle.leer === alle.soll[ 0 ] && alle.an === 'true,false,false', `${ s } ${ w }: Am Anfang stehen alle ${ alle.soll[ 0 ] } Plätze da` );
		await p.focus( '[data-zeig="da"]' );
		await p.keyboard.press( 'Enter' );
		const da = await lies();
		await p.click( '[data-zeig="leer"]' );
		const leer = await lies();
		melde( da.leer === 0 && da.da === alle.da && da.an === 'false,true,false' && leer.da === 0 && leer.leer === alle.leer && leer.an === 'false,false,true', `${ s } ${ w }: Die Knöpfe zeigen nur die beklebten oder nur die freien Plätze` );
		await p.click( '.sammel__vorn .knopf' );
		await p.waitForTimeout( 300 );
		const mail = await p.evaluate( () => ( { oben: document.getElementById( 'mitmachen' ).getBoundingClientRect().top, ziel: decodeURIComponent( document.querySelector( '.sammel__bitte .knopf' ).href ) } ) );
		melde( Math.abs( mail.oben ) < 160 && /^mailto:kontakt@[^?]+\?subject=Foto fürs Sammelalbum&body=/.test( mail.ziel ) && mail.ziel.includes( 'Ich habe das Foto selbst gemacht' ), `${ s } ${ w }: Der Knopf oben führt zur Bitte, die Mail ist vorbereitet` );
		await p.close();
	}
	const ohne = await seite( { viewport: { width: 390, height: 844 }, javaScriptEnabled: false } );
	await ohne.goto( BASIS + s, { waitUntil: 'load' } );
	melde( ! await ohne.locator( '[data-zeig]' ).first().isVisible() && await ohne.locator( '.sammel__seite li' ).first().isVisible(), `${ s }: Ohne JavaScript stehen alle Plätze da, ohne tote Knöpfe` );
	await ohne.close();
}
for ( const s of liste( 'WIEGE' ) ) {
	for ( const [ w, h ] of [ [ 390, 844 ], [ 1366, 768 ] ] ) {
		const p = await seite( { viewport: { width: w, height: h }, reducedMotion: 'reduce' } );
		await p.goto( BASIS + s, { waitUntil: 'load' } );
		await p.waitForFunction( () => document.querySelector( '.wiege__team' ).open === ( innerWidth > 639 ) );
		const lies = () => p.evaluate( () => { const q = ( x ) => document.querySelector( '.wiege ' + x ), t = ( x ) => q( x ).textContent.replace( /\u00a0/g, ' ' ).replace( /[\u00ad\u2060]/g, '' ).trim(), zahl = ( x ) => ( q( x ).getAttribute( 'd' ).match( /M/g ) || [] ).length; return { saison: t( '[data-saison]' ), satz: t( '[data-satz]' ), name: t( '[data-name]' ), ort: t( '[data-ort]' ), weg: t( '[data-weg]' ), hell: zahl( '.wiege__punkte.ist-hell' ), strahlen: zahl( '.wiege__strahlen' ), liste: q( '[data-liste]' ).children.length, team: parseInt( t( '[data-team]' ), 10 ), da: [ ...document.querySelectorAll( '.wiege [data-liste] .ist-da' ) ].map( ( l ) => l.dataset.wer ).join(), x: +q( '.wiege__da' ).getAttribute( 'cx' ), y: +q( '.wiege__da' ).getAttribute( 'cy' ), hash: location.hash }; } );
		const heil = ( a ) => a.hell === a.liste && a.hell === a.team && a.strahlen === a.hell && a.hell > 10;
		const jetzt = await lies(), bis = +await p.getAttribute( '.wiege__regler input', 'max' );
		melde( heil( jetzt ) && jetzt.saison.startsWith( String( bis ) ) && jetzt.hash === '', `${ s } ${ w }: Am Anfang leuchtet die Mannschaft von heute` );
		await p.focus( '.wiege__regler input' );
		await p.keyboard.press( 'Home' );
		const erste = await lies();
		melde( heil( erste ) && erste.saison === '1965/66' && erste.satz !== jetzt.satz && erste.hash === '#1965' && await p.getAttribute( '[data-schritt="-1"]', 'aria-disabled' ) === 'true', `${ s } ${ w }: Der Regler geht mit der Tastatur bis 1965 zurück` );
		await p.focus( '[data-schritt="1"]' );
		for ( let i = 0; i < 5; i++ ) await p.keyboard.press( 'Enter' );
		const siebzig = await lies();
		melde( heil( siebzig ) && siebzig.saison === '1970/71' && siebzig.name === 'Klaus-Dieter Sieloff' && siebzig.ort.startsWith( 'Tilsit, heute Sowetsk' ) && siebzig.da === 'klaus-dieter-sieloff' && await p.evaluate( () => document.activeElement.dataset.schritt === '1' ), `${ s } ${ w }: Die Knöpfe gehen Saison für Saison, gezeigt wird, wer am weitesten weg geboren ist` );
		/* Ein Tipp auf den Punkt von Craig Moore, der 1970 noch gar nicht dabei war. */
		const ort = await p.evaluate( () => { const k = document.querySelector( '.wiege__karte' ); scrollBy( 0, k.getBoundingClientRect().top - 60 ); const m = JSON.parse( document.getElementById( 'w-daten' ).textContent ).leute.find( ( l ) => l[ 0 ] === 'craig-moore' ), n = k.getScreenCTM(); return [ n.a * m[ 4 ] + n.e, n.d * m[ 5 ] + n.f, m[ 4 ], m[ 5 ] ]; } );
		await p.mouse.click( ort[ 0 ], ort[ 1 ] );
		const moore = await lies();
		melde( moore.name === 'Craig Moore' && moore.ort === 'Sydney, Australien' && moore.weg.startsWith( '16.600 Kilometer' ) && moore.x === ort[ 2 ] && moore.y === ort[ 3 ] && moore.saison === '1970/71' && moore.hash === '#craig-moore', `${ s } ${ w }: Ein Tipp auf einen Punkt zeigt den Spieler, die Saison bleibt` );
		await p.waitForFunction( () => document.querySelector( '.wiege [data-ansage]' ).textContent.startsWith( 'Craig Moore, geboren in Sydney' ), null, { timeout: 3000 } ).then( () => true, () => false ).then( ( gesagt ) => melde( gesagt, `${ s } ${ w }: Die Auswahl wird angesagt` ) );
		await p.goto( 'about:blank' );
		await p.goto( BASIS + s + '#allan-simonsen', { waitUntil: 'load' } );
		const allan = await lies();
		melde( heil( allan ) && allan.name === 'Allan Simonsen' && allan.da === 'allan-simonsen' && /^197\d/.test( allan.saison ) && await p.evaluate( () => Object.keys( localStorage ).filter( ( k ) => k.startsWith( 'fd-' ) ).length ) === 0, `${ s } ${ w }: Die Adresse führt zum Spieler und in seine Zeit, gespeichert wird nichts` );
		await p.close();
	}
	const ohne = await seite( { viewport: { width: 390, height: 844 }, javaScriptEnabled: false } );
	await ohne.goto( BASIS + s, { waitUntil: 'load' } );
	melde( await ohne.locator( '[data-liste] li' ).first().isVisible() && await ohne.locator( '.wiege__fuss tbody tr' ).count() > 450 && ! await ohne.locator( '.wiege__regler' ).isVisible(), `${ s }: Ohne JavaScript bleiben Karte, Liste und Tabellen, ohne tote Regler` );
	await ohne.close();
}

for ( const s of liste( 'PUNKT' ) ) {
	for ( const [ w, h ] of [ [ 390, 844 ], [ 1366, 768 ] ] ) {
		const p = await seite( { viewport: { width: w, height: h }, reducedMotion: 'reduce' } );
		await p.goto( BASIS + s, { waitUntil: 'load' } );
		await p.waitForSelector( '[data-schritt][aria-disabled]' );
		const lies = () => p.evaluate( () => { const t = ( q ) => document.querySelector( '.vompunkt ' + q ).textContent.replace( /\u00a0/g, ' ' ).replace( /[\u00ad\u2060]/g, '' ).trim(), d = ( k ) => ( document.querySelector( `.vompunkt__${ k }.ist-wahl` ).getAttribute( 'd' ).match( /M/g ) || [] ).length; return { name: t( '[data-name]' ), zahl: +t( '[data-zahl]' ), fehl: +( t( '[data-fehl]' ).match( /\d+/ ) || [ 0 ] )[ 0 ], drin: d( 'drin' ), weg: d( 'fehl' ), wahl: document.querySelector( '[data-schuetze]' ).selectedOptions[ 0 ].text.split( ',' )[ 0 ], was: t( '[data-was]' ), min: t( '[data-min]' ), spiel: t( '[data-spiel]' ), stelle: t( '[data-stelle]' ), hash: location.hash, ring: document.querySelector( '.vompunkt__da' ).classList.contains( 'ist-fehl' ) }; } );
		const eins = ( a, name ) => a.name === name && a.wahl === name && a.zahl === a.drin && a.fehl === a.weg && a.stelle.endsWith( `von ${ a.zahl + a.fehl }` );
		const anfang = await lies();
		melde( eins( anfang, 'Wilfried Hannes' ) && anfang.zahl === 33 && anfang.fehl === 7 && anfang.min === '89.' && anfang.spiel === '1:0 gegen Dortmund' && anfang.hash === '', `${ s } ${ w }: Am Anfang leuchten die 33 von Hannes, gewählt ist das 1:0 in der 89. Minute` );
		/* Ein Tipp auf den ersten Ball unten links im Tor: Egon Milder gegen Dortmund. Darüber schwebt der erste verschossene von Netzer. */
		const tippe = async ( x, y ) => { const o = await p.evaluate( ( [ x, y ] ) => { const t = document.querySelector( '.vompunkt__tor' ); t.parentElement.scrollIntoView( { block: 'center' } ); const n = t.getScreenCTM(); return [ n.a * x + n.e, n.d * y + n.f ]; }, [ x, y ] ); await p.mouse.click( o[ 0 ], o[ 1 ] ); };
		await tippe( 5, 105 );
		const milder = await lies();
		await tippe( 5, -12 );
		const netzer = await lies();
		melde( eins( milder, 'Egon Milder' ) && milder.was === 'Das 1:1' && milder.spiel === '4:5 gegen Dortmund' && ! milder.ring && eins( netzer, 'Günter Netzer' ) && netzer.was === 'Verschossen' && netzer.spiel === '3:3 bei Karlsruhe' && netzer.ring && netzer.hash === '#netzer', `${ s } ${ w }: Ein Tipp auf einen Ball zeigt genau diesen Elfmeter, auch einen verschossenen` );
		melde( await p.getAttribute( '[data-schritt="-1"]', 'aria-disabled' ) === 'true' && await p.getAttribute( '[data-schritt="1"]', 'aria-disabled' ) === 'false', `${ s } ${ w }: Vor dem ersten ist Schluss` );
		await p.focus( '[data-schritt="1"]' );
		await p.keyboard.press( 'Enter' );
		const weiter = await lies();
		melde( eins( weiter, 'Günter Netzer' ) && weiter.stelle.startsWith( '2. von' ) && weiter.hash === '#netzer-2' && await p.evaluate( () => document.activeElement.dataset.schritt === '1' ), `${ s } ${ w }: Die Knöpfe gehen seine Elfmeter entlang, der Fokus bleibt` );
		await p.selectOption( '[data-schuetze]', 'bensebaini' );
		const ramy = await lies();
		await p.waitForFunction( () => document.querySelector( '.vompunkt [data-ansage]' ).textContent.startsWith( 'Ramy Bensebaini, 9 verwandelt. 1. von 9' ), null, { timeout: 3000 } ).then( () => true, () => false ).then( ( gesagt ) => melde( gesagt && eins( ramy, 'Ramy Bensebaini' ) && ramy.fehl === 0, `${ s } ${ w }: Auswahl wechselt den Schützen und sagt ihn an` ) );
		await p.evaluate( () => { window.geteilt = null; const alt = window.dctBild; window.dctBild = ( w ) => { window.geteilt = [ w.zahl, w.text ]; return alt && null; }; } );
		await p.click( 'button[data-bild]' );
		await p.waitForFunction( () => window.geteilt, null, { timeout: 3000 } ).then( () => p.evaluate( () => window.geteilt.join( ' ' ) ), () => '' ).then( ( b ) => melde( /^9 /.test( b ) && b.includes( 'Bensebaini' ), `${ s } ${ w }: Der Knopf baut ein Bild zum gewählten Schützen` ) );
		await p.goto( 'about:blank' );
		await p.goto( BASIS + s + '#hannes-40', { waitUntil: 'load' } );
		const letzter = await lies();
		melde( eins( letzter, 'Wilfried Hannes' ) && letzter.stelle === '40. von 40' && letzter.was === 'Verschossen' && await p.evaluate( () => Object.keys( localStorage ).filter( ( k ) => k.startsWith( 'fd-' ) ).length ) === 0, `${ s } ${ w }: Die Adresse führt zum richtigen Ball, gespeichert wird nichts` );
		await p.close();
	}
	const ohne = await seite( { viewport: { width: 390, height: 844 }, javaScriptEnabled: false } );
	await ohne.goto( BASIS + s, { waitUntil: 'load' } );
	melde( await ohne.locator( '.vompunkt__liste li' ).count() > 50 && await ohne.locator( '[data-elfmeter] tbody tr' ).count() > 350 && ! await ohne.locator( '[data-schuetze]' ).isVisible() && ! await ohne.locator( '[data-schritt]' ).first().isVisible(), `${ s }: Ohne JavaScript bleiben Tor, Liste und Tabelle, ohne tote Knöpfe` );
	await ohne.close();
}
// Gladbachs Torjäger: Auswahl, Knöpfe, Regler und Adresse zeigen immer denselben Spieler, die Säulen tragen genau seine Tore.
for ( const s of liste( 'TORE' ) ) {
	for ( const [ w, h ] of [ [ 390, 844 ], [ 1366, 768 ] ] ) {
		const p = await seite( { viewport: { width: w, height: h }, reducedMotion: 'reduce' } );
		await p.goto( BASIS + s, { waitUntil: 'load' } );
		await p.waitForSelector( '.torjaeger__auswahl select option', { state: 'attached' } );
		const lies = () => p.evaluate( () => { const t = ( q ) => document.querySelector( '.torjaeger ' + q ).textContent.trim(), i = [ ...document.querySelectorAll( '.torjaeger__saeulen i' ) ]; return { zahl: +t( '[data-zahl]' ), name: t( '[data-name]' ), wahl: document.querySelector( '[data-spieler]' ).selectedOptions[ 0 ].text.split( ',' )[ 0 ], hell: i.reduce( ( n, e ) => n + +e.style.getPropertyValue( '--tw' ), 0 ), da: i.findIndex( ( e ) => e.classList.contains( 'ist-da' ) ), regler: +document.querySelector( '.torjaeger__bild input' ).value, saison: t( '[data-saison]' ), leute: t( '[data-schuetzen]' ), zeile: document.querySelector( '.torjaeger__liste .ist-wahl' )?.textContent || '' }; } );
		const eins = ( a, name ) => a.name === name && a.wahl === name && a.da === a.regler && a.hell >= a.zahl;
		const anfang = await lies();
		melde( eins( anfang, 'Jupp Heynckes' ) && anfang.zahl === 195 && anfang.hell === 195 && anfang.zeile.includes( 'Jupp Heynckes' ) && anfang.saison === '1973/74: 93 Tore' && /Heynckes\s30/.test( anfang.leute ), `${ s } ${ w }: Oben steht Jupp Heynckes mit 195 Toren, seine beste Saison ist gewählt` );
		await p.click( '[data-schritt="1"]' );
		const zwei = await lies();
		await p.focus( '[data-schritt="-1"]' );
		await p.keyboard.press( 'Enter' );
		await p.keyboard.press( 'Enter' );
		melde( eins( zwei, 'Herbert Laumen' ) && eins( await lies(), 'Jupp Heynckes' ) && await p.getAttribute( '[data-schritt="-1"]', 'aria-disabled' ) === 'true' && await p.evaluate( () => document.activeElement.dataset.schritt === '-1' ), `${ s } ${ w }: Die Knöpfe gehen die Liste entlang, vor dem Ersten ist Schluss und der Fokus bleibt` );
		await p.selectOption( '[data-spieler]', 'nielsen-peter' );
		melde( eins( await lies(), 'Peter Nielsen' ) && await p.evaluate( () => location.hash ) === '#nielsen-peter' && await p.locator( '[data-spieler] option' ).count() > 200, `${ s } ${ w }: Auswahl trennt die beiden Nielsens` );
		await p.focus( '.torjaeger__bild input' );
		await p.keyboard.press( 'Home' );
		const erste = await lies();
		melde( erste.da === 0 && erste.saison === '1965/66: 57 Tore' && erste.name === 'Peter Nielsen' && ( await p.getAttribute( '.torjaeger__bild input', 'aria-valuetext' ) ).startsWith( '1965/66: 57 Tore, Rupp 16, Netzer 13' ), `${ s } ${ w }: Der Regler wählt die Saison und lässt den Spieler stehen` );
		await p.locator( '[data-schuetzen] button' ).first().focus();
		await p.keyboard.press( 'Enter' );
		const rupp = await lies();
		melde( eins( rupp, 'Bernd Rupp' ) && rupp.da === 0 && await p.evaluate( () => document.activeElement.matches( '[data-schuetzen] b' ) && document.activeElement.textContent === 'Rupp' ), `${ s } ${ w }: Name in der Saisonzeile wählt den Spieler, Saison und Fokus bleiben` );
		await p.selectOption( '[data-spieler]', 'ketelaer' );
		await p.waitForFunction( () => document.querySelector( '.torjaeger [role="status"]' ).textContent.startsWith( 'Marcel Ketelaer, 1 Tor. Platz' ), null, { timeout: 3000 } ).then( () => true, () => false ).then( async ( gesagt ) => melde( gesagt && ( await lies() ).saison === '1999/00: 60 Tore in der 2. Liga', `${ s } ${ w }: Ansage zählt richtig, die 2. Liga steht auch als Wort da` ) );
		await p.selectOption( '[data-spieler]', 'criens' );
		const criens = await lies(), weg = await p.locator( '[data-weg]' ).evaluate( ( e ) => [ e.textContent.trim(), new URL( e.href ).pathname ] );
		await p.selectOption( '[data-spieler]', { index: await p.locator( '[data-spieler] option' ).count() - 1 } );
		melde( eins( criens, 'Hans-Jörg Criens' ) && /^Alle \d+ Tore von Hans-Jörg Criens$/.test( weg[ 0 ] ) && weg[ 1 ] === '/gladbacher/hans-joerg-criens/' && /^Mehr über /.test( ( await p.locator( '[data-weg]' ).textContent() ).trim() ), `${ s } ${ w }: Der Verweis führt zur Seite des Gewählten, auch wenn er nur einmal traf` );
		await p.locator( '.torjaeger__liste summary' ).click();
		await p.locator( '.torjaeger__liste details [data-wer] a' ).last().click();
		await p.waitForURL( /\/(gladbacher|spieler)\/[a-z-]+\/$/ );
		melde( await p.locator( 'main h1' ).count() === 1, `${ s } ${ w }: Der Letzte aus der langen Liste hat eine eigene Seite` );
		await p.goto( 'about:blank' );
		await p.goto( BASIS + s + '#van-lent', { waitUntil: 'load' } );
		melde( eins( await lies(), 'Arie van Lent' ) && await p.evaluate( () => Object.keys( localStorage ).filter( ( k ) => k.startsWith( 'fd-' ) ).length ) === 0, `${ s } ${ w }: Adresse mit Spieler, gespeichert wird nichts` );
		await p.close();
	}
	const ohne = await seite( { viewport: { width: 390, height: 844 }, javaScriptEnabled: false } );
	await ohne.goto( BASIS + s, { waitUntil: 'load' } );
	melde( await ohne.locator( '.torjaeger a[href*="/saison/"] >> visible=true' ).count() > 5, `${ s }: Die Spiele mit den meisten Toren führen zum Spielzettel` );
	melde( await ohne.locator( '.torjaeger__saeulen i' ).count() > 50 && await ohne.locator( '.torjaeger__liste li' ).count() > 20 && ( await ohne.locator( '[data-zahl]' ).textContent() ).trim() === '195' && ! await ohne.locator( '[data-spieler]' ).isVisible() && ! await ohne.locator( '[data-schritt]' ).first().isVisible() && ! await ohne.locator( '.torjaeger__bild input' ).isVisible(), `${ s }: Ohne JavaScript bleiben Bild und Listen, ohne tote Knöpfe` );
	await ohne.close();
}
// Ein Torjäger: Bild, Knöpfe und Text zeigen immer dasselbe Tor.
for ( const s of liste( 'TORSEITE' ) ) {
	for ( const [ w, h ] of [ [ 390, 844 ], [ 1366, 768 ] ] ) {
		const p = await seite( { viewport: { width: w, height: h }, reducedMotion: 'reduce' } );
		await p.goto( BASIS + s, { waitUntil: 'load' } );
		const lies = () => p.evaluate( () => { const t = ( q ) => document.querySelector( '.torseite ' + q ).textContent.trim().replace( /\u00a0/g, ' ' ), k = document.querySelector( '.torseite__wahl' ).getBoundingClientRect(), f = document.querySelector( '[data-feld]' ).getBoundingClientRect(); return { stand: t( '[data-stand]' ), wann: t( '[data-wann]' ), nr: t( '[data-nr]' ), spiel: t( '[data-spiel]' ), weg: document.querySelector( '[data-zettel]' ).href, x: ( k.left + k.width / 2 - f.left ) / f.width, y: ( k.top + k.height / 2 - f.top ) / f.height }; } );
		const tore = await p.evaluate( () => JSON.parse( document.getElementById( 's-daten' ).textContent ).tore );
		const passt = ( a, i ) => a.nr === `Tor ${ i + 1 } von ${ tore.length }` && a.stand === tore[ i ][ 3 ] && a.wann === tore[ i ][ 4 ].replace( /\u00a0/g, ' ' ) && Math.abs( a.x * 100 - tore[ i ][ 0 ] ) < 1 && Math.abs( a.y * 100 - tore[ i ][ 1 ] ) < 1;
		const anfang = await lies();
		await p.click( '[data-schritt="1"]' );
		await p.click( '[data-schritt="1"]' );
		const drei = await lies();
		await p.focus( '[data-schritt="-1"]' );
		for ( let i = 0; i < 3; i++ ) await p.keyboard.press( 'Enter' );
		melde( passt( anfang, 0 ) && passt( drei, 2 ) && passt( await lies(), 0 ) && await p.evaluate( () => document.activeElement.dataset.schritt === '-1' && document.activeElement.getAttribute( 'aria-disabled' ) === 'true' ), `${ s } ${ w }: Die Knöpfe gehen von Tor zu Tor, vor dem ersten ist Schluss und der Fokus bleibt` );
		const gesagt = await p.waitForFunction( () => /^Tor 1, .+ zum \d+:\d+\. Endstand \d+:\d+ /.test( document.querySelector( '.torseite__tafel [role="status"]' ).textContent ), null, { timeout: 3000 } ).then( () => true, () => false );
		melde( gesagt && await p.evaluate( () => !! ( document.querySelector( '[data-schritt="1"]' ).compareDocumentPosition( document.querySelector( '[data-stand]' ) ) & Node.DOCUMENT_POSITION_FOLLOWING ) ), `${ s } ${ w }: Das Tor wird angesagt, beim Vorlesen folgt es auf die Knöpfe` );
		const feld = p.locator( '[data-feld]' ), ziel = tore.length - 1;
		await feld.scrollIntoViewIfNeeded();
		const k = await feld.boundingBox();
		await p.mouse.move( k.x + tore[ ziel ][ 0 ] / 100 * k.width, k.y + tore[ ziel ][ 1 ] / 100 * k.height );
		const ende = await lies();
		melde( passt( ende, ziel ) && ende.spiel.length > 12 && /\/saison\/\d{4}-\d\d\/[a-z0-9-]+\/$/.test( ende.weg ), `${ s } ${ w }: Unter der Maus erscheint das letzte Tor, ${ ende.wann } zum ${ ende.stand }` );
		const saison = p.locator( '.torseite__liste details:not( [open] )' ).first(), zu = ! await saison.locator( 'li' ).first().isVisible();
		await p.locator( '.torseite__liste details:not( [open] ) summary' ).first().click();
		melde( zu && await p.locator( '.torseite__liste details[open]' ).count() === 2 && await p.locator( '.torseite__liste details[open] li' ).last().isVisible(), `${ s } ${ w }: Die nächste Saison klappt auf` );
		await p.close();
	}
	// Von der Spielzeit und vom Spielzettel geht es zum Schützen. Eine Adresse ohne Spiel führt zur Spielzeit.
	const w = await seite( { viewport: { width: 390, height: 844 } } );
	await w.goto( BASIS + '/saison/1973-74/', { waitUntil: 'load' } );
	const zeit = new URL( w.url() ).pathname, erster = await w.locator( '.saisontore li a' ).first().getAttribute( 'href' );
	await w.goto( BASIS + '/saison/1977-78/gladbach-dortmund/', { waitUntil: 'load' } );
	await w.locator( '.uhr li a' ).first().click();
	await w.waitForURL( /\/gladbacher\// );
	melde( zeit === '/spielzeiten/1973-74/' && erster.endsWith( '/gladbacher/jupp-heynckes/' ) && w.url().endsWith( '/gladbacher/jupp-heynckes/' ), 'Von der Spielzeit und vom Spielzettel führt der Name zum Schützen' );
	await w.goto( BASIS + '/torjaeger/jupp-heynckes/', { waitUntil: 'load' } );
	melde( w.url().endsWith( '/gladbacher/jupp-heynckes/' ) && ( await w.goto( BASIS + '/gladbacher/gibt-es-nicht/' ) ).status() === 404 && ( await w.goto( BASIS + '/torjaeger/gibt-es-nicht/' ) ).status() === 404, 'Die alte Adresse eines Torjägers leitet weiter, erfundene Namen gibt es nicht' );
	await w.close();
	const ohne = await seite( { viewport: { width: 390, height: 844 }, javaScriptEnabled: false } );
	await ohne.goto( BASIS + s, { waitUntil: 'load' } );
	melde( ! await ohne.locator( '[data-schritt]' ).first().isVisible() && await ohne.locator( '[data-feld] svg' ).isVisible() && await ohne.locator( '.torseite__liste li' ).count() > 9, `${ s }: Ohne JavaScript bleiben Bild und Liste, ohne tote Knöpfe` );
	await ohne.close();
}
// Alle Gladbacher: Name und Position filtern die Wand zusammen, Enter öffnet den Ersten, gespeichert wird nichts.
for ( const s of liste( 'WAND' ) ) {
	for ( const [ w, h ] of [ [ 390, 844 ], [ 1366, 768 ] ] ) {
		const p = await seite( { viewport: { width: w, height: h }, reducedMotion: 'reduce' } );
		await p.goto( BASIS + s, { waitUntil: 'load' } );
		const da = () => p.locator( '.wand__zeit li >> visible=true' ).allTextContents(), stand = ( wort ) => p.waitForFunction( ( x ) => document.querySelector( '[data-stand]' ).textContent.startsWith( x ), wort, { timeout: 3000 } ).then( () => true, () => false );
		const alle = ( await da() ).length;
		await p.fill( '#w-name', 'möl' );
		const eins = await da(), umlaut = await stand( `${ eins.length } Gladbacher` );
		await p.fill( '#w-name', 'heynckes' );
		await p.click( '.wand [data-pos="Tor"]' );
		const keiner = await stand( 'Auf dieser Position heißt niemand so, auf den anderen einer.' ), leer = ( await da() ).length;
		await p.click( '.wand [data-pos="Sturm"]' );
		const jupp = await da();
		await p.fill( '#w-name', '' );
		const sturm = ( await da() ).length;
		melde( alle > 400 && eins.length > 0 && eins.every( ( n ) => /\b(M[öø]l|Moel)/i.test( n ) ) && umlaut && keiner && ! leer && jupp.length === 1 && jupp[ 0 ].trim() === 'Jupp Heynckes' && sturm > 60 && sturm < alle, `${ s } ${ w }: Name und Position suchen zusammen, die Ansage zählt mit` );
		await p.click( '.wand [data-pos=""]' );
		await p.fill( '#w-name', 'xyz' );
		const fehlt = await stand( 'Niemand' );
		await p.fill( '#w-name', 'kamps' );
		await p.press( '#w-name', 'Enter' );
		await p.waitForURL( /\/gladbacher\/uwe-kamps\/$/ );
		melde( fehlt && ( await p.locator( 'main h1' ).textContent() ).replace( /\s+/g, ' ' ).trim() === 'Uwe Kamps' && await p.locator( '.mann__jahre li' ).count() > 15 && await p.evaluate( () => Object.keys( localStorage ).filter( ( k ) => k.startsWith( 'fd-' ) ).length ) === 0, `${ s } ${ w }: Enter öffnet die Seite, gespeichert wird nichts` );
		await p.close();
	}
	const ohne = await seite( { viewport: { width: 390, height: 844 }, javaScriptEnabled: false } );
	await ohne.goto( BASIS + s, { waitUntil: 'load' } );
	melde( await ohne.locator( '.wand__zeit li a' ).count() > 400 && ! await ohne.locator( '#w-name' ).isVisible(), `${ s }: Ohne JavaScript stehen alle Namen da, ohne totes Suchfeld` );
	await ohne.close();
}
// Deine Spiele: Gespeichert wird erst nach dem ersten Tipp, nur im Browser, und „Alles löschen“ löscht wirklich. Eine geteilte Auswahl wird erst nach Rückfrage übernommen.
for ( const s of liste( 'DEINE' ) ) {
	const ort = ( p ) => p.evaluate( () => localStorage.getItem( 'fd-spiele' ) ), zahl = ( p ) => p.evaluate( () => ( document.querySelector( '[data-stand]' ).hidden ? 0 : +document.querySelector( '[data-zahl]' ).textContent ) );
	const text = ( p, q ) => p.evaluate( ( q ) => document.querySelector( q ).textContent.trim(), q ), offen = ( p ) => p.waitForSelector( '.deine.ist-bereit' );
	for ( const [ w, h ] of [ [ 390, 844 ], [ 1366, 768 ] ] ) {
		const p = await seite( { viewport: { width: w, height: h }, reducedMotion: 'reduce' } ), rufe = [];
		p.on( 'request', ( r ) => rufe.push( r.url() + ( r.postData() || '' ) ) );
		await p.goto( BASIS + s, { waitUntil: 'load' } );
		await offen( p );
		await p.selectOption( '#d-saison', '1994' );
		await p.check( '[name="d-wo"][value="h"]', { force: true } );
		const nur = await p.locator( '[data-liste] li' ).count();
		await p.check( '[name="d-wo"][value=""]', { force: true } );
		melde( await ort( p ) === null && await zahl( p ) === 0 && nur > 16 && nur < await p.locator( '[data-liste] li' ).count(), `${ s } ${ w }: Auswählen allein speichert nichts` );
		await p.locator( '[data-liste] label' ).first().click();
		melde( ( await ort( p ) )?.length === 3 && await zahl( p ) === 1 && await p.locator( '.deine__bilanz' ).isVisible(), `${ s } ${ w }: Ein Tipp merkt sich ein Spiel, die Bilanz erscheint` );
		/* Mit der Tastatur: Der Fokus bleibt auf dem Knopf, also muss die neue Liste angesagt werden. Rückwärts durch die Liste verschwindet kein Kästchen unter der Leiste. */
		await p.focus( '.deine__was [data-schritt="1"]' );
		await p.keyboard.press( 'Enter' );
		const angesagt = await p.waitForFunction( () => [ ...document.querySelectorAll( '.deine > [role="status"]' ) ].map( ( e ) => e.textContent ).find( ( t ) => /^Saison 1995\/96: \d+/.test( t ) ), null, { timeout: 3000 } ).then( ( e ) => e.jsonValue(), () => '' );
		await p.focus( '.deine__was [data-schritt="-1"]' );
		await p.keyboard.press( 'Enter' );
		await p.focus( '[data-weiter] button' );
		let verdeckt = 0;
		for ( let i = await p.locator( '[data-liste] input' ).count(); i-- && art === 'chromium'; ) {
			await p.keyboard.press( 'Shift+Tab' );
			verdeckt += await p.evaluate( () => { const e = document.activeElement, r = e.getBoundingClientRect(); return e.matches( '[data-liste] input' ) && ! document.elementFromPoint( r.x + r.width / 2, r.y + r.height / 2 )?.closest( '[data-liste]' ); } );
		}
		melde( angesagt && ! verdeckt && await p.getAttribute( '[data-liste]', 'aria-label' ) === 'Saison 1994/95', `${ s } ${ w }: Die neue Liste wird angesagt (${ angesagt }), kein Kästchen liegt unter der Leiste (${ verdeckt })` );
		await p.click( '[data-alle]' );
		const alle = await zahl( p ), code = await ort( p );
		melde( alle >= nur && code.length === alle * 3 && /wieder abwählen/.test( await text( p, '[data-alle]' ) ), `${ s } ${ w }: Alle Heimspiele auf einmal (${ alle })` );
		melde( await p.evaluate( () => { const n = ( k ) => parseInt( document.querySelector( `[data-${ k }]` ).textContent, 10 ); return n( 's' ) + n( 'u' ) + n( 'n' ) === +document.querySelector( '[data-zahl]' ).textContent && document.querySelectorAll( '[data-liste] :checked' ).length === +document.querySelector( '[data-zahl]' ).textContent; } ), `${ s } ${ w }: Siege, Remis und Niederlagen ergeben die Summe` );
		await p.reload( { waitUntil: 'load' } );
		await offen( p );
		melde( await zahl( p ) === alle && await p.inputValue( '#d-saison' ) === '1994', `${ s } ${ w }: Nach dem Neuladen ist die Auswahl noch da` );
		await p.click( '[data-leer]' );
		const leer = await ort( p );
		await p.click( '[data-zurueck] button' );
		melde( leer === null && await ort( p ) === code && await zahl( p ) === alle, `${ s } ${ w }: Alles löschen entfernt den Eintrag, Rückgängig bringt ihn zurück` );
		await p.click( '.deine__feld', { position: { x: 20, y: 2 } } );
		melde( await p.inputValue( '#d-saison' ) === '1965', `${ s } ${ w }: Ein Tipp ins Feld wählt die Spielzeit` );
		/* Geisterspiele: gekennzeichnet, aber nicht dabei, wenn man alle Heimspiele auf einmal nimmt. */
		await p.selectOption( '#d-saison', '2020' );
		const geister = await p.locator( '[data-liste] small', { hasText: /ohne\sZuschauer/ } ).count();
		await p.click( '[data-alle]' );
		const drin = await zahl( p ) - alle;
		await p.click( '[data-alle]' );
		melde( geister === 38 && drin === 3 && await zahl( p ) === alle, `${ s } ${ w }: 2020/21 waren ${ geister } Spiele ohne Zuschauer, „alle“ nimmt nur ${ drin } Heimspiele` );
		await p.check( '[name="d-nach"][value="gegner"]', { force: true } );
		await p.selectOption( '#d-gegner', 'Bayern' );
		melde( ( await p.locator( '.deine__zehner' ).allTextContents() ).join() === '2020er,2010er,2000er,1990er,1980er,1970er,1960er', `${ s } ${ w }: Viele Spiele gegen einen Gegner sind nach Jahrzehnten geteilt` );
		await p.goto( 'about:blank' );
		await p.goto( `${ BASIS }${ s }#s=${ code.slice( 0, 6 ) }`, { waitUntil: 'load' } );
		await offen( p );
		const fremd = [ await zahl( p ), await ort( p ), await p.locator( '[data-wahl]' ).isVisible() ];
		await p.click( '[data-lass]' );
		melde( fremd[ 0 ] === 2 && fremd[ 1 ] === code && ! fremd[ 2 ] && await zahl( p ) === alle && await ort( p ) === code && ! p.url().includes( '#' ), `${ s } ${ w }: Geteilte Auswahl ansehen, die eigene bleibt` );
		melde( ! rufe.some( ( r ) => r.includes( code.slice( 0, 6 ) ) ), `${ s } ${ w }: Nichts davon geht an den Server` );
		await p.close();
		const neu = await seite( { viewport: { width: w, height: h } } );
		await neu.goto( `${ BASIS }${ s }#s=${ code }`, { waitUntil: 'load' } );
		await offen( neu );
		const davor = await ort( neu );
		await neu.click( '[data-nimm]' );
		melde( davor === null && await ort( neu ) === code && await zahl( neu ) === alle && await neu.evaluate( () => { const e = document.activeElement; return e.matches( '[data-stand]' ) && e.getBoundingClientRect().top < innerHeight; } ), `${ s } ${ w }: Auf dem anderen Gerät wird erst nach dem Tipp gespeichert` );
		await neu.close();
	}
	const ohne = await seite( { viewport: { width: 390, height: 844 }, javaScriptEnabled: false } );
	await ohne.goto( BASIS + s, { waitUntil: 'load' } );
	melde( await ohne.locator( '.deine__feld svg' ).isVisible() && ! await ohne.locator( '[data-wahl]' ).isVisible() && ! await ohne.locator( '.deine__bilanz' ).isVisible() && await ohne.locator( 'noscript' ).count() > 0, `${ s }: ohne JavaScript steht nur das Feld da` );
	await ohne.close();
}
// Tippspiel: Gespeichert wird erst mit „Tipp abgeben“ und nur im Browser. Mit dem Anpfiff ist Schluss, danach gibt es Punkte. Damit etwas zu rechnen da ist, bekommt die Seite hier vier gespielte Spiele untergeschoben.
for ( const s of liste( 'TIPP' ) ) {
	const ort = ( p ) => p.evaluate( () => localStorage.getItem( 'fd-tipps' ) ), text = ( p, q ) => p.evaluate( ( q ) => document.querySelector( q ).textContent.replace( /\s+/g, ' ' ).trim(), q ), sieht = ( p, q ) => p.locator( q ).isVisible();
	const unter = ( p, sekunden = 0 ) => p.route( ( u ) => u.pathname === s, async ( r ) => {
		const antwort = await r.fetch(), html = await antwort.text();
		await r.fulfill( { response: antwort, body: html.replace( /(id="t-daten">)([^<]+)/, ( x, a, json ) => {
			const d = JSON.parse( json ), alt = ( nr, heim, gegner, tore, rechnung ) => ( { ...d[ 0 ], nr, zeit: 1.7e9 + nr, heim, gegner, den: gegner, tore, rechnung, pokal: nr > 50 ? 1 : 0, runde: nr > 50 ? 'DFB-Pokal, 1. Runde' : `${ nr }. Spieltag`, tag: `${ nr }.8.`, zettel: '' } );
			if ( sekunden ) d[ 0 ].zeit = Date.now() / 1000 + sekunden;
			d[ 0 ].rechnung = [ 1, 2 ];
			return a + JSON.stringify( [ alt( 1, 1, 'Altheim', [ 2, 1 ], [ 1, 0 ] ), alt( 2, 0, 'Neudorf', [ 3, 1 ], [ 1, 2 ] ), alt( 3, 1, 'Ostheim', [ 2, 2 ], [ 2, 2 ] ), alt( 51, 0, 'Westdorf', [ 0, 4 ], null ), ...d ] );
		} ) } );
	} );
	for ( const [ w, h ] of [ [ 390, 844 ], [ 1366, 768 ] ] ) {
		const p = await seite( { viewport: { width: w, height: h }, reducedMotion: 'reduce' } ), rufe = [];
		p.on( 'request', ( r ) => rufe.push( r.url() + ( r.postData() || '' ) ) );
		await p.goto( BASIS + s, { waitUntil: 'load' } );
		await unter( p );
		await p.reload( { waitUntil: 'load' } );
		const plus = p.locator( '[data-um="1"]' ), feld = p.locator( '.tipp__team input' );
		await plus.first().click(); await plus.first().click(); await plus.last().click(); await p.locator( '[data-um="-1"]' ).last().click(); await plus.last().click();
		const davor = [ await ort( p ), await feld.first().inputValue(), await feld.last().inputValue(), await sieht( p, '[data-steht]' ), await p.locator( 'main' ).innerText() ];
		const ansage = await p.locator( '[data-ansage][role="status"]' ).textContent();
		await p.click( '[data-abgabe] button' );
		melde( ansage === `${ ( await p.locator( '.tipp__team label b' ).last().textContent() ) }: 1`, `${ s } ${ w }: Plus und Minus sagen den neuen Stand an (${ ansage })` );
		melde( davor[ 0 ] === null && davor[ 1 ] + davor[ 2 ] === '21' && ! davor[ 3 ] && ! /Rechnung tippt 1:2/.test( davor[ 4 ] ) && ( await ort( p ) )?.length === 5 && await text( p, '[data-antwort]' ) === 'Dein Tipp steht: 2:1. Die Rechnung tippt 1:2.' && await p.evaluate( () => document.activeElement.matches( '[data-steht]' ) ), `${ s } ${ w }: Erst „Tipp abgeben“ speichert, erst dann zeigt die Rechnung ihren Tipp` );
		await p.reload( { waitUntil: 'load' } );
		const wieder = await feld.first().inputValue() + await feld.last().inputValue() + await text( p, '.tipp__liste [aria-current] .tipp__mein' );
		await feld.first().focus();
		await p.keyboard.type( '3' );
		const knopf = await text( p, '[data-abgabe] button' );
		await p.keyboard.press( 'Enter' );
		melde( wieder === '212:1' && knopf === 'Tipp ändern' && /^Dein Tipp steht: 3:1/.test( await text( p, '[data-antwort]' ) ), `${ s } ${ w }: Nach dem Neuladen ist der Tipp da, mit Ziffer und Enter lässt er sich ändern` );
		await feld.first().fill( '99' );
		const hoch = await feld.first().inputValue();
		await feld.first().fill( '3' );
		await p.click( '[data-weiter]' );
		const zweites = await text( p, '[data-paarung]' ), liste2 = await p.locator( '.tipp__liste li' ).count();
		await p.click( '[data-mehr] button' );
		const alle = await p.locator( '.tipp__liste li' ).count();
		await p.locator( '.tipp__liste button' ).nth( alle - 1 ).click();
		melde( hoch === '12' && zweites !== await text( p, '[data-paarung]' ) && alle > liste2 && alle > 10 && await p.evaluate( () => { const r = document.querySelector( '[data-zettel]' ).getBoundingClientRect(); return document.activeElement.matches( '.tipp__team input' ) && r.top > -1 && r.top < innerHeight / 2; } ), `${ s } ${ w }: Weiter zum nächsten Spiel, und aus der Liste jedes andere (${ alle })` );
		await p.goto( 'about:blank' );
		/* Vier gespielte Spiele: 2:1 genau, 2:0 statt 3:1 mit richtiger Differenz, 0:0 statt 2:2, im Pokal 0:1 statt 0:4. Macht 4 + 3 + 2 + 2, ohne Pokal 9. Die Rechnung holt 3 + 0 + 4. */
		const code = '00121' + '00220' + '00300' + '01f01';
		await p.goto( `${ BASIS }${ s }#t=${ code }`, { waitUntil: 'load' } );
		const fremd = [ await sieht( p, '[data-fremd]' ), ( await ort( p ) ).length, await sieht( p, '[data-bilanz]' ) ];
		await p.click( '[data-nimm]' );
		const mein = await ort( p );
		melde( fremd.join() === 'true,5,false' && mein.length === 25 && mein.startsWith( '0012100220' ) && ! p.url().includes( '#' ), `${ s } ${ w }: Tipps aus einem Link kommen erst nach Rückfrage dazu, der eigene bleibt` );
		melde( await text( p, '#t-bilanz-titel' ) === '11 Punkte aus 4 Tipps' && await text( p, '[data-du]' ) === '9' && await text( p, '[data-die]' ) === '7' && await sieht( p, '[data-liga]' ) && await p.locator( '[data-tabelle] tr' ).count() === 4 && /Du: 4, 3, 2, 2\. Die Rechnung: 3, 0, 4, ohne Tipp\./.test( await p.getAttribute( '[data-leiste]', 'aria-label' ) ), `${ s } ${ w }: Die Bilanz stimmt, der Pokal zählt nicht gegen die Rechnung` );
		await p.click( '[data-leer]' );
		const leer = [ await ort( p ), await sieht( p, '[data-bilanz]' ) ];
		await p.click( '[data-zurueck] button' );
		melde( leer.join() === ',false' && await ort( p ) === mein && await sieht( p, '[data-bilanz]' ), `${ s } ${ w }: Alles löschen entfernt den Eintrag, Rückgängig bringt ihn zurück` );
		melde( ! rufe.some( ( r ) => r.includes( code ) || r.includes( mein ) ), `${ s } ${ w }: Kein Tipp geht an den Server` );
		await p.close();
	}
	/* Der Anpfiff: Das Spiel verschwindet von der Tafel, der Tipp bleibt, und wer zu lange wartet, kommt zu spät. */
	const p = await seite( { viewport: { width: 390, height: 844 }, reducedMotion: 'reduce' } );
	await unter( p, 5 );
	await p.goto( BASIS + s, { waitUntil: 'load' } );
	const erstes = await text( p, '[data-paarung]' );
	await p.locator( '[data-um="1"]' ).first().click();
	await p.click( '[data-abgabe] button' );
	const mein = await ort( p );
	await p.waitForFunction( ( x ) => document.querySelector( '[data-paarung]' ).textContent !== x, erstes, { timeout: 15000 } );
	melde( await ort( p ) === mein && /läuft es gerade\. Dein Tipp: 1:0\. Die Rechnung: 1:2\./.test( await text( p, '[data-eben]' ) ), `${ s }: Mit dem Anpfiff rückt das nächste Spiel nach, der Tipp bleibt stehen` );
	await p.evaluate( () => { const echt = Date.now; Date.now = () => echt() + 4e10; } );
	await p.click( '[data-abgabe] button' );
	melde( await ort( p ) === mein, `${ s }: Nach dem Anpfiff wird kein Tipp mehr angenommen` );
	/* Der Browser zählt wie der Server (test/theme.php prüft dieselben Paare). */
	melde( await p.evaluate( () => '2:1 2:1,2:1 3:2,2:1 1:0,2:1 3:0,1:1 1:1,1:1 2:2,0:0 1:1,2:1 1:1,1:1 2:1,1:2 2:1,0:2 1:3,0:2 0:1,0:0 0:0'.split( ',' ).map( ( z ) => window.dctTipp.punkte( ...z.split( ' ' ).map( ( x ) => x.split( ':' ).map( Number ) ) ) ).join( '' ) ) === '4332422000324', `${ s }: Punkte wie auf dem Server` );
	await p.close();
	/* Auf der Startseite steht der eigene Tipp beim nächsten Spiel. */
	const start = await seite( { viewport: { width: 390, height: 844 } } );
	await start.goto( BASIS + '/', { waitUntil: 'load' } );
	const verweis = start.locator( '[data-tipp]' ), vorher = await verweis.innerText(), nr = +await verweis.getAttribute( 'data-tipp' );
	await start.evaluate( ( n ) => localStorage.setItem( 'fd-tipps', n.toString( 36 ).padStart( 3, '0' ) + '21' ), nr );
	await start.reload( { waitUntil: 'load' } );
	melde( vorher === 'Tipp das Ergebnis' && await verweis.innerText() === 'Dein Tipp: 2:1' && ( await verweis.locator( 'a' ).getAttribute( 'href' ) ).endsWith( `${ s }#spiel-${ nr }` ), `${ s }: Auf der Startseite steht der Tipp beim nächsten Spiel` );
	await start.close();
	const ohne = await seite( { viewport: { width: 390, height: 844 }, javaScriptEnabled: false } );
	await ohne.goto( BASIS + s, { waitUntil: 'load' } );
	melde( await ohne.locator( '.tipp__team input' ).first().isDisabled() && ! await sieht( ohne, '[data-plan]' ) && ! await sieht( ohne, '[data-bilanz]' ) && await sieht( ohne, '.tipp__fuss' ) && await ohne.locator( 'main noscript' ).count() > 0, `${ s }: Ohne JavaScript stehen Spiel und Regeln da, die Tafel ist gesperrt` );
	await ohne.close();
}
// Das Häkchen auf dem Spielzettel schreibt in dieselbe Liste.
for ( const s of liste( 'DABEI' ) ) {
	const p = await seite( { viewport: { width: 390, height: 844 } } ), ort = () => p.evaluate( () => localStorage.getItem( 'fd-spiele' ) );
	await p.goto( BASIS + s, { waitUntil: 'load' } );
	await p.waitForSelector( '.imstadion:not([hidden])' );
	const davor = await ort(), ohneLink = ! await p.locator( '.imstadion a' ).isVisible();
	await p.click( '.imstadion label' );
	const drin = await ort();
	await p.click( '.imstadion a' );
	await p.waitForSelector( '.deine.ist-bereit' );
	melde( davor === null && ohneLink && drin?.length === 3 && await p.evaluate( () => document.querySelector( '[data-zahl]' ).textContent === '1' && document.querySelectorAll( '[data-liste] :checked' ).length === 1 ), `${ s }: Ein Häkchen auf dem Spielzettel steht auch in „Deine Spiele“` );
	const zettel = await p.evaluate( () => document.querySelector( '.deine__fakten a' )?.pathname );
	await p.goBack( { waitUntil: 'load' } );
	await p.waitForFunction( () => document.querySelector( '.imstadion input' ).checked );
	await p.click( '.imstadion label' );
	melde( zettel === s && await ort() === null, `${ s }: Zurück am Spielzettel lässt es sich wieder wegnehmen` );
	await p.close();
	const ohne = await seite( { viewport: { width: 390, height: 844 }, javaScriptEnabled: false } );
	await ohne.goto( BASIS + s, { waitUntil: 'load' } );
	melde( ! await ohne.locator( '.imstadion' ).isVisible(), `${ s }: ohne JavaScript steht kein Häkchen da` );
	await ohne.close();
}
// Auswärts: Karte, Ortswahl, Abspielen und Schieberegler. Ohne JavaScript steht eine einfache Karte da.
for ( const s of liste( 'AUSWAERTS' ) ) {
	for ( const [ w, h ] of [ [ 390, 844 ], [ 1366, 768 ] ] ) {
		const p = await seite( { viewport: { width: w, height: h }, reducedMotion: 'reduce' } );
		await p.goto( BASIS + s, { waitUntil: 'load' } );
		await p.waitForSelector( '.reise.ist-bereit' );
		/* Zählt die hellen Punkte im Bild, eine leere Karte hätte keine. */
		const gruen = () => p.evaluate( () => { const c = document.querySelector( '.reise__karte canvas' ), d = c.getContext( '2d' ).getImageData( 0, 0, c.width, c.height ).data; let n = 0; for ( let i = 0; i < d.length; i += 4 ) if ( d[ i ] < 110 && d[ i + 1 ] > 170 && d[ i + 2 ] < 160 ) n++; return n; } );
		const tafel = () => p.evaluate( () => document.querySelector( '.reise__ort' ).textContent );
		const land = await gruen(), koeln = await tafel();
		melde( land > 300 && /^Köln45\skm, \d+ Spiele/.test( koeln ), `${ s } ${ w }: Karte gezeichnet (${ land } grüne Punkte), Köln steht vorn` );
		await p.selectOption( '#r-ort', { label: 'Skopje (1)' } );
		const fern = await p.evaluate( () => [ document.querySelector( '[name="r-blick"]:checked' ).value, document.querySelector( '.reise__ort' ).textContent ] );
		melde( fern[ 0 ] === 'europa' && /1\.530\skm, 1 Spiel.*3:2Kratovo, 28\.\sSeptember\s1995/.test( fern[ 1 ] ), `${ s } ${ w }: Skopje öffnet Europa (${ fern[ 1 ].slice( 0, 60 ) })` );
		/* Zu Skopje gibt es kein Foto, zu Bremen das Stadion mit Fotograf. Ohne Fotopaket entfällt das. */
		if ( await p.evaluate( () => Object.keys( JSON.parse( document.getElementById( 'r-daten' ).textContent ).bilder ).length ) ) {
			const bild = () => p.evaluate( () => { const f = document.querySelector( '.reise__foto' ); return [ f.hidden, f.querySelectorAll( 'img[alt]' ).length, f.textContent ]; } );
			const ohne = await bild();
			await p.selectOption( '#r-ort', await p.evaluate( () => [ ...document.querySelectorAll( '#r-ort option' ) ].find( ( o ) => o.textContent.startsWith( 'Bremen' ) ).value ) );
			const mit = await bild();
			melde( ohne[ 0 ] && ! mit[ 0 ] && mit[ 1 ] === 1 && /Bremen.*Foto:/.test( mit[ 2 ] ), `${ s } ${ w }: Bremen zeigt sein Stadion, Skopje hat kein Foto (${ mit[ 2 ].slice( 0, 50 ) })` );
		}
		await p.locator( '.reise__blick label', { hasText: 'Deutschland' } ).click();
		/* Ein Tipp knapp daneben trifft trotzdem. München liegt unten im Bild, deshalb erst hinrollen. */
		await p.evaluate( () => document.querySelector( '.reise__karte' ).scrollIntoView( { block: 'end', behavior: 'instant' } ) );
		const k = await p.locator( '.reise__karte canvas' ).boundingBox(), z = await p.evaluate( () => { const d = JSON.parse( document.getElementById( 'r-daten' ).textContent ), o = d.orte.find( ( o ) => o[ 0 ] === 'München' ); return [ o[ 1 ], o[ 2 ] ]; } );
		const g = Math.min( k.width / 658, k.height / 872 );
		await p.mouse.click( k.x + k.width / 2 + g * ( z[ 0 ] - 277 ) + 3, k.y + k.height / 2 + g * z[ 1 ] - 3 );
		const muc = await tafel();
		melde( /^München501\skm/.test( muc ), `${ s } ${ w }: Antippen trifft München (${ muc.slice( 0, 30 ) })` );
		await p.locator( '.reise__lauf button' ).click();
		await p.waitForTimeout( 900 );
		const lauf = await p.evaluate( () => [ document.querySelector( '.reise__lauf button' ).textContent, document.querySelector( '.reise__stand' ).hidden, +document.querySelector( '#r-bis' ).value ] );
		await p.locator( '.reise__lauf button' ).click();
		const steht = await p.inputValue( '#r-bis' );
		await p.waitForTimeout( 500 );
		melde( lauf[ 0 ] === 'Anhalten' && ! lauf[ 1 ] && lauf[ 2 ] > 1965 && lauf[ 2 ] < 1975 && steht === await p.inputValue( '#r-bis' ) && await p.textContent( '.reise__lauf button' ) === 'Weiter', `${ s } ${ w }: Abspielen läuft und hält an (${ [ ...lauf, steht, await p.inputValue( '#r-bis' ), await p.textContent( '.reise__lauf button' ) ].join( ', ' ) })` );
		await p.focus( '#r-bis' );
		await p.keyboard.press( 'Home' );
		const anfang = await p.getAttribute( '#r-bis', 'aria-valuetext' );
		await p.keyboard.press( 'End' );
		const ende = await p.getAttribute( '#r-bis', 'aria-valuetext' );
		melde( /^1965\/66, bis dahin 1[7-9] Spiele und/.test( anfang ) && /1\.2\d\d Spiele und 73\d\.\d{3} Kilometer/.test( ende ) && await p.locator( '.reise__stand' ).isHidden(), `${ s } ${ w }: Schieberegler zählt mit (${ ende })` );
		await p.close();
	}
	const ohne = await seite( { viewport: { width: 390, height: 844 }, javaScriptEnabled: false } );
	await ohne.goto( BASIS + s, { waitUntil: 'load' } );
	melde( await ohne.locator( '.reise__karte svg path' ).count() === 5 && ! await ohne.locator( '.reise__lauf' ).isVisible(), `${ s }: Ohne JavaScript steht eine Karte da` );
	await ohne.close();
}
// Alle Trainer: sortieren und zurück, der Link aus einer Spielzeit trifft den richtigen Trainer.
for ( const s of liste( 'TRAINER' ) ) {
	const p = await seite( { viewport: { width: 390, height: 844 } } );
	await p.goto( BASIS + s, { waitUntil: 'load' } );
	const lies = () => p.evaluate( () => [ ...document.querySelectorAll( '.trainer__liste > li' ) ].map( ( l ) => [ l.querySelector( 'h3' ).textContent, +l.dataset.punkte ] ) );
	const vorher = await lies();
	await p.click( '[data-sort="punkte"]' );
	const punkte = await lies();
	melde( vorher.length > 30 && punkte.length === vorher.length && punkte[ 0 ][ 0 ] === 'Hennes Weisweiler' && punkte[ 1 ][ 0 ] === 'Udo Lattek' && punkte.every( ( x, i ) => ! i || x[ 1 ] <= punkte[ i - 1 ][ 1 ] ) && punkte.at( -1 )[ 1 ] === -1, `${ s }: Nach Punkten (${ punkte.slice( 0, 3 ).map( ( x ) => x.join( ' ' ).slice( 0, 24 ) ).join( ', ' ) })` );
	await p.click( '[data-sort="zeit"]' );
	melde( JSON.stringify( await lies() ) === JSON.stringify( vorher ), `${ s }: Zurück nach Zeit` );
	await p.goto( BASIS + s + '#t-23', { waitUntil: 'load' } );
	melde( await p.evaluate( () => document.querySelector( ':target h3' )?.textContent ) === 'Lucien Favre', `${ s }: Anker trifft Lucien Favre` );
	// Das Bild mit allen Linien: Auswahlfeld, Pfeile, Maus und Text zeigen immer denselben Trainer.
	await p.goto( BASIS + s, { waitUntil: 'load' } );
	const daten = await p.evaluate( () => JSON.parse( document.getElementById( 't-daten' ).textContent ) );
	const zeigt = () => p.evaluate( () => { const t = ( q ) => document.querySelector( '.treppen ' + q ).textContent.trim(); return { i: document.querySelector( '[data-wahl]' ).selectedIndex, ganz: t( '[data-name]' ), am: t( '.ist-wahl' ), satz: t( '[data-satz]' ), weg: document.querySelector( '[data-weg]' ).pathname, hoch: document.querySelector( '.treppen' ).offsetHeight, zug: document.querySelector( '.treppen__eine' ).getAttribute( 'd' ).replace( /^M0 \d+/, '' ).replace( /l1-1/g, 's' ).replace( /h1/g, 'u' ).replace( /l1 1/g, 'n' ) }; } );
	const richtig = ( z, i ) => z.i === i && z.ganz === daten[ i ][ 2 ] && z.am === daten[ i ][ 1 ] && z.zug === daten[ i ][ 3 ] && z.satz.replace( /\u00a0/g, ' ' ) === daten[ i ][ 4 ].replace( /\u00a0/g, ' ' ) && daten[ i ][ 5 ].endsWith( z.weg );
	const start = await zeigt();
	await p.click( '.treppen [data-schritt="1"]' );
	const naechster = await zeigt();
	await p.selectOption( '[data-wahl]', { index: daten.length - 1 } );
	const letzter = await zeigt();
	melde( richtig( start, start.i ) && start.ganz === 'Lucien Favre' && richtig( naechster, start.i + 1 ) && richtig( letzter, daten.length - 1 ) && start.hoch === letzter.hoch && await p.getAttribute( '.treppen [data-schritt="1"]', 'aria-disabled' ) === 'true', `${ s }: Alle Linien, vom Start ${ start.ganz } bis ${ letzter.ganz }, ohne dass etwas verrutscht` );
	const feld = p.locator( '.treppen__feld' );
	await feld.scrollIntoViewIfNeeded();
	const kasten = await feld.boundingBox();
	await p.mouse.move( kasten.x + kasten.width - 2, kasten.y + 4 );
	melde( richtig( await zeigt(), 0 ), `${ s }: Unter der Maus erscheint Weisweiler` );
	await p.click( '.treppen [data-weg]' );
	await p.waitForURL( /\/trainer\/hennes-weisweiler\/$/ );
	melde( ( await p.locator( 'h1' ).textContent() ).replace( /\s+/g, ' ' ).trim() === 'Hennes Weisweiler', `${ s }: Von dort geht es zu seiner Seite` );
	await p.close();
}
// Die jüngsten Torschützen: Auswahlfeld, Pfeile, Maus und Text zeigen immer denselben, nichts springt.
for ( const s of liste( 'JUNG' ) ) {
	for ( const [ w, h ] of [ [ 390, 844 ], [ 1366, 768 ] ] ) {
		const p = await seite( { viewport: { width: w, height: h }, reducedMotion: 'reduce' } );
		await p.goto( BASIS + s, { waitUntil: 'load' } );
		const daten = await p.evaluate( () => JSON.parse( document.getElementById( 'f-daten' ).textContent ) );
		const lies = () => p.evaluate( () => { const t = ( q ) => document.querySelector( '.fohlen__feld ' + q ).textContent.trim().replace( /\u00a0/g, ' ' ), n = document.querySelector( '.fohlen__name' ).getBoundingClientRect(), f = document.querySelector( '.fohlen__punkte' ).getBoundingClientRect(), i = document.querySelector( '[data-wahl]' ).selectedIndex; return { i, ganz: t( '[data-name]' ), am: t( '.fohlen__name' ), satz: t( '[data-satz]' ), weg: document.querySelector( '[data-weg]' ).pathname, tore: document.querySelector( '.fohlen__eine' ).getAttribute( 'd' ) === [ ...document.querySelectorAll( '.fohlen__alle g' )[ i ].children ].map( ( x ) => x.getAttribute( 'd' ) ).join( '' ), drin: n.left >= f.left && n.right <= f.right + 1, oben: f.top + scrollY }; } );
		const passt = ( a, i ) => a.i === i && a.ganz === daten[ i ][ 0 ] && a.am === daten[ i ][ 1 ] && a.satz === daten[ i ][ 2 ].replace( /\u00a0/g, ' ' ) && daten[ i ][ 3 ].endsWith( a.weg ) && a.tore && a.drin;
		const start = await lies();
		await p.click( '.fohlen__feld [data-schritt="1"]' );
		const danach = await lies();
		await p.selectOption( '.fohlen__feld [data-wahl]', { index: daten.length - 1 } );
		const ende = await lies();
		await p.selectOption( '.fohlen__feld [data-wahl]', { index: daten.findIndex( ( d ) => d[ 0 ] === 'Wael Mohya' ) } );
		const jung = await lies();
		melde( start.ganz === 'Lothar Matthäus' && start.tore && start.drin && passt( danach, start.i + 1 ) && passt( ende, daten.length - 1 ) && passt( jung, jung.i ) && jung.satz.includes( '17 Jahren und 65 Tagen' ) && await p.getAttribute( '.fohlen__feld [data-schritt="1"]', 'aria-disabled' ) === 'false' && ( w < 960 || start.oben === jung.oben ), `${ s } bei ${ w }: Name, Satz, Punkte und Link gehören zusammen, vom Start ${ start.ganz } bis ${ jung.ganz }` );
		const feld = p.locator( '.fohlen__punkte' );
		await feld.scrollIntoViewIfNeeded();
		const k = await feld.boundingBox(), punkt = await p.evaluate( () => { const f = document.querySelector( '.fohlen__punkte' ), g = [ ...document.querySelectorAll( '[data-wahl] option' ) ].findIndex( ( o ) => o.textContent.startsWith( 'Neuville' ) ), m = [ ...document.querySelectorAll( '.fohlen__alle g' )[ g ].firstChild.getAttribute( 'd' ).matchAll( /M(\d+) (\d+)/g ) ].at( -1 ); return [ m[ 1 ] / f.dataset.breit, m[ 2 ] / f.dataset.hoehe ]; } );
		await p.mouse.move( k.x + punkt[ 0 ] * k.width, k.y + punkt[ 1 ] * k.height );
		melde( ( await lies() ).ganz === 'Oliver Neuville', `${ s } bei ${ w }: Unter der Maus erscheint der Schütze` );
		await p.close();
	}
}
// Ein Trainer: Bild, Knöpfe und Text zeigen immer dasselbe Spiel, nichts springt.
for ( const s of liste( 'BANK' ) ) {
	for ( const [ w, h ] of [ [ 390, 844 ], [ 1366, 768 ] ] ) {
		const p = await seite( { viewport: { width: w, height: h }, reducedMotion: 'reduce' } );
		await p.goto( BASIS + s, { waitUntil: 'load' } );
		const spiele = await p.evaluate( () => JSON.parse( document.getElementById( 'b-daten' ).textContent ) );
		const lies = () => p.evaluate( () => { const t = ( q ) => document.querySelector( '.bank ' + q ).textContent.trim().replace( /\u00a0/g, ' ' ), k = document.querySelector( '.torseite__wahl' ).getBoundingClientRect(), f = document.querySelector( '[data-feld]' ).getBoundingClientRect(); return { stand: t( '[data-stand]' ), wer: t( '[data-wer]' ), nr: t( '[data-nr]' ), danach: t( '[data-danach]' ), weg: document.querySelector( '[data-zettel]' ).href, oben: Math.round( f.top + scrollY ), x: ( k.left + k.width / 2 - f.left ) / f.width, y: ( k.top + k.height / 2 - f.top ) / f.height }; } );
		const passt = ( a, i ) => a.nr === `Spiel ${ i + 1 } von ${ spiele.length }` && a.stand === spiele[ i ][ 2 ] && a.wer === spiele[ i ][ 3 ].replace( /\u00a0/g, ' ' ) && a.danach === spiele[ i ][ 4 ].replace( /\u00a0/g, ' ' ) && a.weg === spiele[ i ][ 5 ] && Math.abs( a.x * 100 - spiele[ i ][ 0 ] ) < 1 && Math.abs( a.y * 100 - spiele[ i ][ 1 ] ) < 1;
		const anfang = await lies();
		await p.click( '[data-schritt="1"]' );
		await p.click( '[data-schritt="1"]' );
		const drei = await lies();
		await p.focus( '[data-schritt="-1"]' );
		for ( let i = 0; i < 3; i++ ) await p.keyboard.press( 'Enter' );
		melde( passt( anfang, 0 ) && passt( drei, 2 ) && passt( await lies(), 0 ) && await p.evaluate( () => document.activeElement.dataset.schritt === '-1' && document.activeElement.getAttribute( 'aria-disabled' ) === 'true' ), `${ s } ${ w }: Die Knöpfe gehen von Spiel zu Spiel, vor dem ersten ist Schluss und der Fokus bleibt` );
		melde( await p.waitForFunction( () => /^Spiel 1, \d+:\d+ .+ Bilanz bis hierhin: /.test( document.querySelector( '.torseite__tafel [role="status"]' ).textContent.replace( /\u00a0/g, ' ' ) ), null, { timeout: 3000 } ).then( () => true, () => false ), `${ s } ${ w }: Das Spiel wird angesagt` );
		const feld = p.locator( '[data-feld]' ), oben = new Set();
		await feld.scrollIntoViewIfNeeded();
		const k = await feld.boundingBox();
		for ( let i = 0; i <= 40; i++ ) { await p.mouse.move( k.x + 1 + i / 40 * ( k.width - 2 ), k.y + k.height / 2 ); oben.add( ( await lies() ).oben ); }
		await p.mouse.move( k.x + spiele.at( -1 )[ 0 ] / 100 * k.width, k.y + k.height / 2 );
		const ende = await lies();
		melde( ( passt( ende, spiele.length - 1 ) || passt( ende, spiele.length - 2 ) ) && oben.size === 1 && /\/saison\/\d{4}-\d\d\/[a-z0-9-]+\/$/.test( ende.weg ), `${ s } ${ w }: Unter der Maus erscheint rechts außen ${ ende.stand } ${ ende.wer }, das Bild bleibt stehen` );
		await p.close();
	}
	const ohne = await seite( { viewport: { width: 390, height: 844 }, javaScriptEnabled: false } );
	await ohne.goto( BASIS + s, { waitUntil: 'load' } );
	melde( ! await ohne.locator( '[data-schritt]' ).first().isVisible() && await ohne.locator( '[data-feld] svg' ).isVisible() && await ohne.locator( '.bank__saisons tbody tr' ).count() > 0, `${ s }: Ohne JavaScript bleiben Bild und Tabelle, ohne tote Knöpfe` );
	await ohne.close();
}
// Überraschungen: Regler, Knöpfe und Text zeigen dieselbe Säule, das Bild darunter bleibt stehen.
for ( const s of liste( 'CHANCE' ) ) {
	for ( const [ w, h ] of [ [ 320, 640 ], [ 390, 844 ], [ 768, 1024 ], [ 1366, 768 ] ] ) {
		const p = await seite( { viewport: { width: w, height: h }, reducedMotion: 'reduce' } );
		await p.goto( BASIS + s, { waitUntil: 'load' } );
		await p.evaluate( () => document.fonts.ready );
		const d = await p.evaluate( () => JSON.parse( document.getElementById( 'c-daten' ).textContent ) );
		const lies = () => p.evaluate( () => { const q = ( x ) => document.querySelector( x ), t = ( x ) => q( x ).textContent.trim().replace( /\u00a0/g, ' ' ), r = q( '.chance__bild input' ); return { i: +r.value, zahl: +t( '[data-zahl]' ), satz: t( '[data-satz]' ), wer: [ ...document.querySelectorAll( '[data-wer] a' ) ].map( ( a ) => a.textContent.trim().replace( /\u00a0/g, ' ' ) ), da: [ ...document.querySelectorAll( '.chance__saeulen i' ) ].findIndex( ( e ) => e.matches( '.ist-da' ) ), oben: Math.round( q( '.chance__saeulen' ).getBoundingClientRect().bottom + scrollY ), sagt: r.getAttribute( 'aria-valuetext' ).replace( /\u00a0/g, ' ' ) }; } );
		const glatt = ( x ) => x.replace( /\u00a0/g, ' ' ), passt = ( a ) => a.da === a.i && a.zahl === d[ a.i ][ 0 ] && a.satz === glatt( d[ a.i ][ 1 ] ) && a.wer.join() === d[ a.i ][ 3 ].map( ( x ) => glatt( x[ 0 ] ) ).join() && a.sagt.startsWith( `${ a.zahl } Prozent. ${ a.satz }.` );
		const anfang = await lies();
		await p.click( '[data-schritt="1"]' );
		const eins = await lies();
		melde( passt( anfang ) && passt( eins ) && eins.i === anfang.i + 1, `${ s } ${ w }: Anfangs stehen da ${ anfang.zahl } Prozent, der Knopf geht zu ${ eins.zahl }` );
		melde( await p.waitForFunction( ( z ) => document.querySelector( '.chance__feld [role="status"]' ).textContent.startsWith( `${ z } Prozent` ), eins.zahl, { timeout: 3000 } ).then( () => true, () => false ), `${ s } ${ w }: Die neue Säule wird angesagt` );
		const oben = new Set(), falsch = [];
		for ( let i = 0; i < d.length; i++ ) { await p.evaluate( ( n ) => { const r = document.querySelector( '.chance__bild input' ); r.value = n; r.dispatchEvent( new Event( 'input', { bubbles: true } ) ); }, i ); const a = await lies(); oben.add( a.oben ); if ( ! passt( a ) || a.i !== i ) falsch.push( i ); }
		melde( ! falsch.length && oben.size === 1, `${ s } ${ w }: Alle ${ d.length } Säulen stimmen mit dem Text überein, das Bild bleibt stehen${ falsch.length ? `, falsch: ${ falsch }` : '' }${ oben.size > 1 ? `, springt zwischen ${ [ ...oben ].sort().join( ', ' ) }` : '' }` );
		await p.focus( '[data-schritt="1"]' );
		await p.keyboard.press( 'Enter' );
		melde( ( await lies() ).i === d.length - 1 && await p.evaluate( () => document.querySelector( '[data-schritt="1"]' ).getAttribute( 'aria-disabled' ) === 'true' && document.activeElement.dataset.schritt === '1' ), `${ s } ${ w }: Hinter der letzten Säule ist Schluss, der Fokus bleibt` );
		await p.focus( '.chance__bild input' );
		await p.keyboard.press( 'ArrowLeft' );
		melde( passt( await lies() ) && ( await lies() ).i === d.length - 2, `${ s } ${ w }: Der Regler geht auch mit den Pfeiltasten` );
		await p.close();
	}
	const p = await seite( { viewport: { width: 390, height: 844 } } );
	await p.goto( BASIS + s, { waitUntil: 'load' } );
	const erste = p.locator( '.chance__listen li' ).first(), text = ( await erste.textContent() ).replace( /\u00a0/g, ' ' ), prozent = text.match( /(\d+)\s*%/ )[ 1 ];
	await erste.locator( 'a' ).click();
	await p.waitForURL( /\/saison\// );
	melde( ( await p.locator( '.zettel__fakten li' ).first().textContent() ).replace( /[\s\u00a0]+/g, '' ).startsWith( `${ prozent }%SiegchancevordemAnpfiff` ), `${ s }: Die Liste führt zum Spielzettel, dort steht dieselbe Chance (${ prozent } %)` );
	await p.click( '.zettel__fakten li:first-child .pfeil' );
	await p.waitForURL( BASIS + s );
	melde( true, `${ s }: Von dort geht es zurück zur Liste` );
	await p.close();
	const ohne = await seite( { viewport: { width: 390, height: 844 }, javaScriptEnabled: false } );
	await ohne.goto( BASIS + s, { waitUntil: 'load' } );
	melde( ! await ohne.locator( '[data-schritt]' ).first().isVisible() && await ohne.locator( '.chance__saeulen' ).isVisible() && await ohne.locator( '[data-wer] a' ).count() > 0, `${ s }: Ohne JavaScript bleiben Bild und Text, ohne tote Knöpfe` );
	await ohne.close();
}
// Der Saisonschal: andere Saison über Auswahl, Pfeil und Wand, die Zurück-Taste und was dabei stehen bleibt.
for ( const s of liste( 'SCHAL' ) ) {
	for ( const [ w, h ] of [ [ 320, 640 ], [ 390, 844 ], [ 1366, 768 ] ] ) {
		const p = await seite( { viewport: { width: w, height: h }, reducedMotion: 'reduce' } );
		await p.goto( BASIS + s, { waitUntil: 'load' } );
		const lies = () => p.evaluate( () => { const q = ( x ) => document.querySelector( x ), l = [ ...document.querySelectorAll( '.strick__schal li' ) ]; return { name: q( '#s-saison' ).textContent, wahl: q( '.strick__wahl select' ).selectedOptions[ 0 ].textContent, spiele: l.length, passt: [ 's', 'u', 'n' ].every( ( a ) => l.filter( ( x ) => x.classList.contains( `ist-${ a }` ) ).length === +q( `.strick__wolle .ist-${ a } b` ).textContent ), farbe: l.every( ( x ) => { const [ t, g ] = x.querySelector( 'b' ).textContent.split( ':' ).map( Number ); return x.classList.contains( t > g ? 'ist-s' : t === g ? 'ist-u' : 'ist-n' ); } ), titel: document.title, pfad: location.pathname, wolle: q( '[data-neu="wolle"] h3' ).textContent, wand: q( '.strick__wand [aria-current]' )?.textContent || '' }; } );
		const fertig = ( name ) => p.waitForFunction( ( n ) => document.querySelector( '#s-saison' ).textContent === n && ! document.querySelector( '.strick__buehne.ist-unterwegs' ), name, { timeout: 8000 } ).then( () => true, () => false );
		const gut = ( a, name ) => a.name === name && a.wahl === name && a.passt && a.farbe && a.wolle.includes( name ) && a.wand.startsWith( name );
		const anfang = await lies();
		melde( gut( anfang, anfang.name ) && await p.evaluate( () => document.querySelector( '.strick__wahl [data-schritt="1"]' ).getAttribute( 'aria-disabled' ) === 'true' ), `${ s } ${ w }: Zuerst hängt ${ anfang.name } da, ${ anfang.spiele } Streifen` );
		await p.selectOption( '.strick__wahl select', { label: '1970/71' } );
		await fertig( '1970/71' );
		const a = await lies();
		melde( gut( a, '1970/71' ) && a.spiele === 34 && a.pfad.endsWith( '/1970-71/' ) && a.titel.includes( '1970/71' ), `${ s } ${ w }: Die Auswahl hängt 1970/71 auf, Adresse und Titel gehen mit (${ a.titel })` );
		await p.focus( '.strick__wahl [data-schritt="-1"]' );
		await p.keyboard.press( 'Enter' );
		await fertig( '1969/70' );
		const c = await lies();
		melde( gut( c, '1969/70' ) && await p.evaluate( () => document.activeElement.dataset.schritt === '-1' && /1969\/70: 23 Siege/.test( document.querySelector( '[data-ansage]' ).textContent ) ), `${ s } ${ w }: Der Pfeil geht eine Saison zurück, der Fokus bleibt, die Bilanz wird angesagt` );
		await p.locator( '.strick__wand a', { hasText: '1991/92' } ).click();
		await fertig( '1991/92' );
		await p.waitForTimeout( 150 );
		const d = await lies(), oben = await p.evaluate( () => document.querySelector( '.strick__buehne' ).getBoundingClientRect().top );
		melde( gut( d, '1991/92' ) && d.spiele === 38 && oben > -40 && oben < h / 2 && await p.evaluate( () => document.activeElement.id === 's-saison' ), `${ s } ${ w }: Ein Schal von der Wand hängt groß da, mit 38 Streifen` );
		await p.goBack();
		await fertig( '1969/70' );
		await p.goBack();
		await fertig( '1970/71' );
		await p.goBack();
		await fertig( anfang.name );
		const e = await lies();
		melde( gut( e, anfang.name ) && e.spiele === anfang.spiele && ( BASIS + s ).endsWith( e.pfad ), `${ s } ${ w }: Dreimal zurück, dann ist alles wie am Anfang` );
		melde( await p.evaluate( () => ! localStorage.length && document.documentElement.scrollWidth <= innerWidth ), `${ s } ${ w }: Nichts gespeichert, nichts ragt hinaus` );
		await p.close();
	}
	const p = await seite( { viewport: { width: 390, height: 844 } } );
	await p.goto( BASIS + s, { waitUntil: 'load' } );
	await p.click( '[data-hintergrund]' );
	await p.waitForSelector( 'dialog.bildkarte[open]' );
	await p.waitForFunction( () => document.querySelector( '.bildkarte img' ).complete );
	const g = await p.evaluate( () => { const i = document.querySelector( '.bildkarte img' ), r = document.querySelector( '.bildkarte' ).getBoundingClientRect(); return [ i.naturalWidth, i.naturalHeight, i.alt, r.top >= 0 && r.bottom <= innerHeight, Math.abs( i.width / i.height - i.naturalWidth / i.naturalHeight ) < .01 ]; } );
	melde( g[ 0 ] === 1290 && g[ 1 ] === 2796 && g[ 2 ].length > 20 && g[ 3 ] && g[ 4 ], `${ s }: Hintergrund fürs Handy, ${ g[ 0 ] } mal ${ g[ 1 ] } und unverzerrt` );
	await p.close();
	const weg = await seite( { viewport: { width: 390, height: 844 } } );
	await weg.goto( BASIS + s, { waitUntil: 'load' } );
	const druckt = await weg.evaluate( () => { let n = 0; window.print = () => n++; document.querySelector( '.strick [data-drucken]' ).click(); return n; } );
	melde( druckt === 1, `${ s }: Der Knopf druckt die Strickvorlage` );
	await weg.evaluate( () => { window.fetch = () => Promise.reject( new Error( 'aus' ) ); } );
	await weg.selectOption( '.strick__wahl select', { label: '1974/75' } );
	melde( await weg.waitForURL( /1974-75/ ).then( () => true, () => false ), `${ s }: Kommt die Saison nicht an, lädt die Seite ganz normal` );
	await weg.close();
	const ohne = await seite( { viewport: { width: 390, height: 844 }, javaScriptEnabled: false } );
	await ohne.goto( BASIS + s, { waitUntil: 'load' } );
	const da = await ohne.locator( '.strick__schal li' ).count();
	await ohne.locator( '.strick__wand a', { hasText: '1970/71' } ).click();
	await ohne.waitForURL( /1970-71/ );
	melde( da > 0 && ! await ohne.locator( '.strick__wahl' ).isVisible() && ! await ohne.locator( '[data-bild]' ).isVisible() && await ohne.locator( '.strick__schal li' ).count() === 34, `${ s }: Ohne JavaScript führen die Schals an der Wand zu ihrer Seite` );
	await ohne.close();
}
// Zu Hause: sieben, blättern, einen Platz antippen. Die Zahlen stimmen mit dem überein, was ohne JavaScript dasteht.
for ( const s of liste( 'HEIM' ) ) {
	for ( const [ w, h ] of [ [ 320, 640 ], [ 390, 844 ], [ 768, 1024 ], [ 1366, 768 ] ] ) {
		const p = await seite( { viewport: { width: w, height: h } } );
		await p.goto( BASIS + s, { waitUntil: 'load' } );
		const lies = () => p.evaluate( () => ( { zahlen: [ ...document.querySelectorAll( '.daheim__legende b' ) ].map( ( b ) => +b.textContent ), tafel: document.querySelector( '.daheim__tafel' ).textContent.replace( /[\u00a0\u2060\u00ad]/g, ( z ) => ( z === '\u00a0' ? ' ' : '' ) ), weg: document.querySelector( '.daheim__wege a' )?.getAttribute( 'href' ) || '', zu: [ ...document.querySelectorAll( '.daheim__blaettern button' ) ].map( ( k ) => k.getAttribute( 'aria-disabled' ) ), rahmen: document.querySelectorAll( '.tribuene__wahl[d^="M"]' ).length } ) );
		const summe = ( z ) => z.reduce( ( a, b ) => a + b, 0 ), anfang = await lies(), im_bild = await p.evaluate( () => [ ...document.querySelectorAll( '.tribuene > path:is(.ist-s, .ist-u, .ist-n)' ) ].reduce( ( n, e ) => n + e.getAttribute( 'd' ).split( 'z' ).length - 1, 0 ) );
		melde( summe( anfang.zahlen ) === im_bild && anfang.rahmen === 1 && /gegen/.test( anfang.tafel ), `${ s } ${ w }: ${ im_bild } Plätze, so viele wie Spiele, das jüngste steht auf der Tafel` );
		/* Antippen: der letzte Platz von 1977/78, das 12:0 */
		const ziel = await p.evaluate( () => { const t = document.querySelector( '.tribuene' ); t.scrollIntoView( { block: 'center' } ); const f = t.querySelector( '.fern' ).getBBox(), r = t.getBoundingClientRect(), k = r.width / 394; return [ r.left + ( f.x + f.width - 8 ) * k, r.top + ( f.y + f.height - 6 ) * k ]; } );
		await p.mouse.click( ...ziel );
		const zwoelf = await lies();
		melde( /12:0gegen Dortmund29\. April 1978, im Düsseldorfer Rheinstadion/.test( zwoelf.tafel ) && zwoelf.weg.endsWith( '/1977-78/gladbach-dortmund/' ) && zwoelf.rahmen === 1, `${ s } ${ w }: Der letzte Platz von 1977/78 ist das 12:0 in Düsseldorf` );
		await p.click( '.daheim__blaettern button:first-child' );
		melde( /gegen Schalke8\. April 1978/.test( ( await lies() ).tafel ), `${ s } ${ w }: Der Pfeil geht ein Heimspiel zurück` );
		await p.selectOption( '#h-gegner', 'Offenbach' );
		const o = await lies();
		melde( summe( o.zahlen ) === 9 && o.zahlen[ 2 ] === 0 && /gegen Offenbach/.test( o.tafel ) && o.zu[ 1 ] === 'true' && o.zu[ 0 ] === 'false' && await p.locator( '.tribuene.ist-gesiebt' ).count() === 2, `${ s } ${ w }: Offenbach kam neunmal und gewann nie` );
		await p.selectOption( '#h-art', 'n' );
		const leer = await lies();
		melde( summe( leer.zahlen ) === 0 && /Kein Spiel/.test( leer.tafel ) && leer.rahmen === 0 && leer.zu.every( ( z ) => z === 'true' ), `${ s } ${ w }: Gibt es kein Spiel, sagt die Tafel das` );
		await p.selectOption( '#h-gegner', '' );
		await p.selectOption( '#h-art', '' );
		const ende = await lies();
		melde( ende.zahlen.join() === anfang.zahlen.join() && ende.rahmen === 1 && await p.evaluate( () => ! localStorage.length && ! sessionStorage.length && document.documentElement.scrollWidth <= innerWidth ), `${ s } ${ w }: Ohne Auswahl ist alles wie am Anfang, nichts gespeichert, nichts ragt hinaus` );
		await p.close();
	}
	const ohne = await seite( { viewport: { width: 390, height: 844 }, javaScriptEnabled: false } );
	await ohne.goto( BASIS + s, { waitUntil: 'load' } );
	melde( await ohne.locator( '.tribuene' ).count() === 2 && ! await ohne.locator( '#h-gegner' ).isVisible() && ! await ohne.locator( '.daheim__tafel' ).isVisible() && ! await ohne.locator( '.daheim [data-bild]' ).isVisible() && await ohne.locator( '.billett' ).count() === 6, `${ s }: Ohne JavaScript stehen die Tribünen da, ohne tote Knöpfe` );
	await ohne.close();
}
// Gladbach gegen alle: sortieren, zum Gegner, Ergebnis antippen, und die Kästchen ergeben zusammen die Bilanz.
// Pokal: Der Regler zeigt jede Spielzeit, ein Link aus der Suche klappt den Gegner auf.
// Abpfiff: Der Regler rechnet Tabelle, Platz und Spiele neu, die Adresse merkt sich die Minute.
for ( const s of liste( 'SAISON' ) ) {
	// Spielzettel: Von der Ergebnisliste kommt man zum Spiel, dort stimmen Stand, Minuten und Blättern.
	const p = await seite( { viewport: { width: 390, height: 844 } } );
	await p.goto( BASIS + s );
	const erste = p.locator( '.saison__ergebnisse li a' ).first();
	if ( ! await erste.count() ) { console.log( `${ s }: noch kein Spielzettel, übersprungen` ); await p.close(); continue; }
	const zeile = ( await p.locator( '.saison__ergebnisse li' ).first().textContent() ).match( /(\d+:\d+)/ )[ 1 ];
	await Promise.all( [ p.waitForURL( /\/\d{4}-\d\d\/|spielzettel=/ ), erste.click() ] );
	const z = await p.evaluate( () => ( { stand: [ ...document.querySelectorAll( '.spieltag__tafel b' ) ].map( ( b ) => b.textContent ).join( ':' ), minuten: [ ...document.querySelectorAll( '.fuehrung__legende b' ) ].reduce( ( a, b ) => a + +b.textContent, 0 ), felder: [ ...document.querySelectorAll( '.uhr li b' ) ].map( ( b ) => { const [ h, g ] = b.textContent.split( ':' ).map( Number ), d = document.querySelector( '.spieltag__tafel span' ).classList.contains( 'ist-wir' ) ? h - g : g - h; return b.className === ( d > 0 ? 'ist-vorn' : d ? 'ist-hinten' : 'ist-gleich' ); } ), letzter: [ ...document.querySelectorAll( '.uhr li b' ) ].at( -1 )?.textContent, tore: document.querySelectorAll( '.uhr li' ).length, h1: document.querySelectorAll( 'h1' ).length, link: document.querySelector( 'link[rel="canonical"]' )?.href || '' } ) );
	melde( z.stand === zeile && z.h1 === 1 && ( ! z.tore || ( z.felder.every( Boolean ) && z.letzter === z.stand && z.minuten % 30 === 0 && z.tore === z.stand.split( ':' ).reduce( ( a, b ) => a + +b, 0 ) ) ), `${ s }: Spielzettel zum letzten Spiel stimmt (${ z.stand }, ${ z.minuten } Minuten, ${ z.tore } Tore)` );
	melde( z.link === '' || z.link.replace( /^https?:\/\/[^/]+/, '' ) === p.url().replace( /^https?:\/\/[^/]+/, '' ), `${ s }: Spielzettel nennt seine eigene Adresse` );
	const eng = await p.evaluate( () => { const r = [ ...document.querySelectorAll( '.uhr li' ) ].map( ( l ) => l.getBoundingClientRect() ); return r.some( ( a, i ) => r.some( ( b, j ) => j > i && a.left < b.right - 1 && b.left < a.right - 1 && a.top < b.bottom - 1 && b.top < a.bottom - 1 ) ); } );
	melde( ! eng, `${ s }: Kein Tor steht auf einem anderen` );
	await Promise.all( [ p.waitForNavigation(), p.click( '.blaettern [rel="prev"]' ) ] );
	melde( await p.locator( '.zettel h1' ).count() === 1 && await p.locator( '.blaettern [rel="next"]' ).count() === 2, `${ s }: Zurückblättern führt zum Spiel davor` );
	await p.close();
}
for ( const s of liste( 'SAISON' ) ) {
	// Frühere Spielzettel: aus dem Spielarchiv zum Spiel, von dort zur Spielzeit, und der Zufall führt immer zu einem Spiel.
	const p = await seite( { viewport: { width: 390, height: 844 } } );
	await p.goto( BASIS + s.replace( /saison\/?$/, 'spielarchiv' ) + '#gegner=Union+Berlin', { waitUntil: 'load' } );
	const alt = p.locator( '.archiv__liste li a[href*="/saison/20"][href*="union"]' ).last();
	if ( ! await alt.count().catch( () => 0 ) && ! await alt.waitFor( { timeout: 4000 } ).then( () => 1, () => 0 ) ) { console.log( `${ s }: keine früheren Spielzettel, übersprungen` ); await p.close(); continue; }
	await Promise.all( [ p.waitForURL( /\/saison\/\d{4}-\d\d\// ), alt.click() ] );
	melde( await p.locator( '.zettel h1' ).count() === 1 && /union/.test( p.url() ) && await p.locator( '.spieltag__werte li' ).count() === 3, `${ s }: Vom Spielarchiv zu einem früheren Spiel (${ await p.locator( '.zettel h1' ).textContent() })` );
	await Promise.all( [ p.waitForURL( /spielzeiten\/\d{4}/ ), p.locator( '.blaettern a:not([rel])' ).first().click() ] );
	const m = await p.evaluate( () => ( { summe: [ ...document.querySelectorAll( '.zeit__minuten b' ) ].reduce( ( a, b ) => a + +b.textContent.replace( '.', '' ), 0 ), streifen: [ ...document.querySelectorAll( '.zeit__spiele .ausschlag' ) ].map( ( b ) => [ ...b.querySelectorAll( 'path:not(.halbzeit)' ) ].reduce( ( a, w ) => a + [ ...w.getAttribute( 'd' ).matchAll( /M(\d+) [\d.]+(?:V[\d.]+)?H(\d+)/g ) ].reduce( ( x, z ) => x + ( z[ 2 ] - z[ 1 ] ), 0 ), 0 ) - 3 ) } ) );
	melde( m.streifen.length > 25 && m.streifen.every( ( n ) => n === 90 ) && m.summe === m.streifen.length * 90, `${ s }: Minuten der Spielzeit stimmen (${ m.streifen.length } Spiele, ${ m.summe } Minuten)` );
	await p.goto( BASIS + '/saison/zufall/' );
	melde( /\/saison\/\d{4}-\d\d\/[a-z0-9-]+\/$/.test( p.url() ) && await p.locator( '.zettel h1' ).count() === 1, `${ s }: Irgendein Spiel (${ p.url().split( '/saison/' )[ 1 ] })` );
	await p.close();
}
for ( const s of liste( 'SAISON' ) ) {
	// Vor dem Anpfiff: Vom nächsten Spiel zum Spielzettel, die drei Chancen ergeben 100, die Streifen sind volle Spiele.
	const p = await seite( { viewport: { width: 390, height: 844 } } );
	await p.goto( BASIS + s );
	const link = p.locator( '.saison__naechstes a', { hasText: 'Chancen, Form und Vergleich' } );
	if ( ! await link.count() ) { console.log( `${ s }: kein nächstes Spiel, übersprungen` ); await p.close(); continue; }
	await Promise.all( [ p.waitForURL( /\/\d{4}-\d\d\/|spielzettel=/ ), link.click() ] );
	const z = await p.evaluate( () => ( { h1: document.querySelector( 'h1' ).textContent, chancen: [ ...document.querySelectorAll( '.chancen b' ) ].map( ( b ) => +b.textContent ), streifen: [ ...document.querySelectorAll( '.vor__form .ausschlag' ) ].map( ( b ) => [ ...b.querySelectorAll( 'path:not(.halbzeit)' ) ].reduce( ( a, w ) => a + [ ...w.getAttribute( 'd' ).matchAll( /M(\d+) [\d.]+(?:V[\d.]+)?H(\d+)/g ) ].reduce( ( x, z ) => x + ( z[ 2 ] - z[ 1 ] ), 0 ), 0 ) - 3 ), spalten: new Set( [ ...document.querySelectorAll( '.vor__vergleich tr' ) ].map( ( r ) => r.children.length ) ).size } ) );
	melde( ( ! z.chancen.length || ( z.chancen.reduce( ( a, b ) => a + b, 0 ) === 100 && ( z.h1.includes( 'Prozent' ) ? z.h1.replace( /\u00a0/g, ' ' ).includes( `${ z.chancen[ 0 ] } Prozent` ) : z.h1.length > 9 ) ) ) && z.streifen.every( ( n ) => n === 90 ) && z.spalten <= 1, `${ s }: Spielzettel vor dem Anpfiff stimmt (${ z.chancen.join( ', ' ) }, ${ z.streifen.length } Streifen)` );
	await Promise.all( [ p.waitForNavigation(), p.locator( '.blaettern [rel="prev"]' ).first().click() ] );
	melde( await p.locator( '.zettel .uhr, .zettel__verlauf, .zettel__raster' ).count() > 0 && await p.locator( '.blaettern [rel="next"]' ).count() === 2, `${ s }: Davor steht das letzte gespielte Spiel` );
	await p.close();
}
for ( const s of liste( 'TRANSFERS' ) ) {
	// Oben auf einen Namen tippen: Der Eintrag steht im Bild, und Gründe und Quellen sind offen.
	const p = await seite( { viewport: { width: 390, height: 844 } } );
	await p.goto( BASIS + s );
	const wer = await p.evaluate( () => document.querySelector( '.geruecht.ist-klein' )?.id );
	if ( ! wer ) { console.log( `${ s }: kein eingeklappter Eintrag, übersprungen` ); await p.close(); continue; }
	const lies = () => p.evaluate( ( id ) => { const e = document.getElementById( id ), k = e.getBoundingClientRect(); return { auf: e.querySelector( 'details' ).open, oben: k.top }; }, wer );
	const vor = await lies();
	await p.click( `.leiter a[href="#${ wer }"]` );
	await p.waitForTimeout( 500 );
	const nach = await lies();
	melde( ! vor.auf && nach.auf && nach.oben > -5 && nach.oben < 300, `${ s }: Vom Namen zum Eintrag, Gründe und Quellen gehen auf` );
	const felder = await p.evaluate( () => [ ...document.querySelectorAll( '.geruechte .zehner' ) ].map( ( z ) => z.children.length ) );
	melde( felder.length > 0 && felder.every( ( n ) => n === 10 ), `${ s }: Jeder Balken hat zehn Felder` );
	await p.click( '.leiter__legende a' );
	await p.waitForTimeout( 500 );
	melde( await p.evaluate( () => { const y = document.querySelector( '#t-regeln' ).getBoundingClientRect().top; return y > -5 && y < 300; } ), `${ s }: Von der Übersicht zur Erklärung der Stufen` );
	await p.close();
}
for ( const s of liste( 'ABPFIFF' ) ) {
	const p = await seite( { viewport: { width: 390, height: 844 } } );
	await p.goto( BASIS + s, { waitUntil: 'load' } );
	const lies = () => p.evaluate( () => {
		const t = ( q ) => document.querySelector( q ).textContent.trim(), wir = document.querySelector( '.abpfiff__tabelle .ist-wir' );
		return { min: t( '[data-minute]' ), platz: t( '[data-platz]' ), punkte: t( '[data-punkte]' ), satz: t( '[data-satz]' ), reihe: wir.cells[ 0 ].textContent, pkt: wir.cells[ 3 ].textContent, ende: wir.cells[ 4 ].textContent, stelle: [ ...wir.parentNode.rows ].indexOf( wir ) + 1, stand: [ ...document.querySelectorAll( '.abpfiff__spiele b' ) ].map( ( b ) => b.textContent ).join(), schluss: [ ...document.querySelectorAll( '.abpfiff__spiele small' ) ].map( ( b ) => /(\d+:\d+)/.exec( b.textContent )[ 1 ] ).join() };
	} );
	const passt = ( z ) => z.platz === `${ z.reihe }.` && +z.reihe === z.stelle && z.punkte === z.pkt;
	const vor = await lies(), php = await p.evaluate( ( u ) => fetch( u ).then( ( r ) => r.text() ).then( ( h ) => [ ...new DOMParser().parseFromString( h, 'text/html' ).querySelectorAll( '.abpfiff__tabelle tbody tr' ) ].map( ( z ) => z.textContent.replace( /\s+/g, ' ' ).trim() ).join( '|' ) ), BASIS + s );
	const js = await p.evaluate( () => [ ...document.querySelectorAll( '.abpfiff__tabelle tbody tr' ) ].map( ( z ) => z.textContent.replace( /\s+/g, ' ' ).trim() ).join( '|' ) );
	melde( passt( vor ) && php === js && vor.satz.startsWith( `Nach ${ vor.min } Minuten` ), `${ s }: Server und Browser rechnen dieselbe Tabelle (${ vor.satz })` );
	await p.click( '[data-schritt="1"]' );
	const nach = await lies();
	const naechste = +vor.min + 1;
	melde( nach.min === ( naechste > 90 ? '90+' : `${ naechste }` ) && passt( nach ) && new URL( p.url() ).hash === `#${ naechste }`, `${ s }: Plus geht eine Minute weiter und steht in der Adresse (${ nach.min })` );
	await p.waitForTimeout( 600 );
	melde( ( await p.locator( '.abpfiff__lauf [role="status"]' ).textContent() ).startsWith( nach.satz ), `${ s }: Plus wird angesagt` );
	await p.focus( '.abpfiff input' );
	await p.keyboard.press( 'End' );
	const ende = await lies();
	melde( ende.min === '90+' && passt( ende ) && ende.platz === ende.ende && ende.stand === ende.schluss && await p.locator( '.abpfiff__spiele .ist-weg, .abpfiff__spiele .ist-mehr' ).count() === 0, `${ s }: Zum Abpfiff stimmt alles mit dem Ende überein (${ ende.platz })` );
	await p.goto( 'about:blank' );
	await p.goto( `${ BASIS }${ s }#45`, { waitUntil: 'load' } );
	const pause = await lies();
	melde( pause.min === '45' && passt( pause ), `${ s }: Link auf die Pause (${ pause.satz })` );
	await p.click( '.abpfiff [data-bild]' );
	await p.waitForSelector( 'dialog[open] img', { timeout: 8000 } );
	melde( await p.evaluate( () => document.querySelector( 'dialog[open] img' ).naturalHeight === 1350 ), `${ s }: Als Bild` );
	await p.close();
}
for ( const s of liste( 'PROGNOSE' ) ) {
	const p = await seite( { viewport: { width: 390, height: 844 } } );
	await p.goto( BASIS + s, { waitUntil: 'load' } );
	const r = await p.evaluate( async () => {
		const d = JSON.parse( document.querySelector( '[data-prognose]' ).dataset.prognose ), li = document.querySelector( '.halten li' );
		const laeufe = ( f ) => new Promise( ( gut ) => window.dctLaeufe( d, new Map( f ), ( ab ) => gut( Math.round( ab * 100 ) ) ) );
		const feld = ( k ) => document.querySelectorAll( `.hundert ${ k }` ).length;
		const aus = [];
		for ( const o of [ 0, 1, 2 ] ) aus.push( await laeufe( [ [ +li.dataset.spiel, o ] ] ) );
		return { ohne: await laeufe( [] ), jetzt: Math.round( d.jetzt[ 0 ] * 100 ), aus, da: [ ...li.querySelectorAll( 'b' ) ].map( ( b ) => parseInt( b.textContent.replace( /\D/g, '' ) ) ), kaesten: feld( 'i' ), ab: feld( '.ist-ab' ), zahl: +document.querySelector( '.prognose__feld li.ist-ab b' ).textContent };
	} );
	melde( r.ohne === r.jetzt && String( r.aus ) === String( r.da ), `${ s }: Server und Browser rechnen dasselbe (${ r.ohne }; ${ r.aus })` );
	melde( r.kaesten === 100 && r.ab === r.zahl && Math.abs( r.ab - r.jetzt ) < 2, `${ s }: 100 Kästchen, davon ${ r.ab } abgestiegen` );
	const stand = async () => ( await p.textContent( '.halten__stand' ) ).replace( /\u00a0/g, ' ' ), fertig = () => p.waitForFunction( () => ! document.querySelector( '.ist-dran' ), null, { timeout: 20000 } );
	const knopf = p.locator( '.halten .ist-wir .ist-gut' ), vorher = await stand();
	await knopf.click();
	await fertig();
	const eins = await stand();
	await p.locator( '.halten li:not(.ist-wir) .ist-gut' ).first().click();
	await fertig();
	const zwei = await stand();
	melde( eins !== vorher && eins.includes( 'einem Tipp' ) && parseInt( eins ) === r.aus[ r.da.indexOf( Math.min( ...r.da ) ) ] && parseInt( zwei ) <= parseInt( eins ), `${ s }: Tippen rechnet neu (${ zwei.trim().replace( /\s+/g, ' ' ) })` );
	await p.click( '[data-leer]' );
	await fertig();
	melde( await stand() === vorher && await p.locator( '.halten [aria-pressed="true"]' ).count() === 0, `${ s }: Leeren stellt den Anfang wieder her` );
	await p.click( '.prognose [data-bild]' );
	await p.waitForSelector( 'dialog[open] img', { timeout: 8000 } );
	melde( await p.evaluate( () => document.querySelector( 'dialog[open] img' ).naturalHeight === 1350 ), `${ s }: Als Bild` );
	await p.click( 'dialog[open] [data-zu]' );
	await knopf.click();
	const gesperrt = await p.locator( '.halten__stand [data-bild]' ).isDisabled();
	await fertig();
	await p.click( '.halten__stand [data-bild]' );
	await p.waitForSelector( 'dialog[open] img', { timeout: 8000 } );
	const tippbild = await p.getAttribute( 'dialog[open] img', 'alt' );
	melde( gesperrt && tippbild.includes( `: ${ parseInt( eins ) }. ` ) && tippbild.includes( ', wenn ' ), `${ s }: Eigener Tipp als Bild, erst nach dem Rechnen (${ tippbild })` );
	await p.close();
}
// Mit der Tastatur bis an den Rand: Der Knopf ist dann gesperrt, behält aber den Fokus.
for ( const s of [ ...liste( 'MINUTEN' ), ...liste( 'ABPFIFF' ), ...liste( 'RAETSEL' ) ] ) {
	const p = await seite( { viewport: { width: 390, height: 844 }, reducedMotion: 'reduce' } );
	await p.goto( BASIS + s, { waitUntil: 'load' } );
	const plus = p.locator( '[data-schritt="1"]' ).first(), minus = p.locator( '[data-schritt="-1"]' ).first();
	await plus.waitFor();
	for ( const [ taste, hin, rand ] of [ [ 'End', minus, plus ], [ 'Home', plus, minus ] ] ) {
		await p.locator( 'main input[type="range"]' ).first().focus();
		await p.keyboard.press( taste );
		await hin.click();
		await rand.focus();
		const vorher = await rand.getAttribute( 'aria-disabled' );
		await p.keyboard.press( 'Enter' );
		const wert = () => p.locator( 'main input[type="range"]' ).first().inputValue(), ende = await wert();
		await p.keyboard.press( 'Enter' );
		melde( vorher === 'false' && await rand.getAttribute( 'aria-disabled' ) === 'true' && await wert() === ende && await rand.evaluate( ( e ) => e === document.activeElement ), `${ s }: Am ${ taste === 'End' ? 'Ende' : 'Anfang' } (${ ende }) behält der Knopf den Fokus` );
	}
	await p.close();
}
// Wer über einen Regler hinweg nach unten wischt, will rollen und nicht verstellen. Echte Wischgesten gibt es nur in Chromium.
for ( const [ s, wahl ] of art === 'chromium' ? [ ...liste( 'ABPFIFF' ).map( ( x ) => [ x, '.abpfiff__lauf input' ] ), ...liste( 'POKAL' ).map( ( x ) => [ x, '.jahre input' ] ) ] : [] ) {
	const p = await seite( { viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true } );
	await p.goto( BASIS + s, { waitUntil: 'load' } );
	const regler = p.locator( wahl ).first();
	await regler.evaluate( ( e ) => e.scrollIntoView( { block: 'center', behavior: 'instant' } ) );
	await p.waitForTimeout( 400 );
	const kasten = await regler.boundingBox(), lies = () => p.evaluate( ( q ) => [ document.querySelector( q ).value, scrollY ], wahl ), vorher = await lies(), cdp = await p.context().newCDPSession( p );
	const x = kasten.x + kasten.width * .3;
	let y = kasten.y + kasten.height / 2;
	await cdp.send( 'Input.dispatchTouchEvent', { type: 'touchStart', touchPoints: [ { x, y } ] } );
	for ( let i = 0; i < 12; i++ ) { y -= 12; await cdp.send( 'Input.dispatchTouchEvent', { type: 'touchMove', touchPoints: [ { x, y } ] } ); await p.waitForTimeout( 16 ); }
	await cdp.send( 'Input.dispatchTouchEvent', { type: 'touchEnd', touchPoints: [] } );
	await p.waitForTimeout( 400 );
	const nachher = await lies();
	melde( nachher[ 0 ] === vorher[ 0 ] && nachher[ 1 ] - vorher[ 1 ] > 60, `${ s }: Wischen über den Regler rollt nur (${ vorher[ 0 ] } bleibt ${ nachher[ 0 ] }, ${ Math.round( nachher[ 1 ] - vorher[ 1 ] ) } px)` );
	await p.close();
}
for ( const s of liste( 'SPIELTAG' ) ) {
	// Ein Spieltag auf Bestellung: Die Antworten des Servers kommen aus der Prüfung, die Rechnung ist echt.
	const p = await seite( { viewport: { width: 390, height: 844 } } );
	if ( ! p.clock ) { console.log( `${ s }: Diese Fassung von Playwright kann die Uhr nicht stellen, übersprungen` ); await p.close(); continue; }
	await p.clock.install();
	const echt = await ( await p.request.get( BASIS + '/?dct_spieltag=1' ) ).json(), d = echt.daten;
	const nr = d.rest.findIndex( ( r ) => r[ 0 ] === d.wir || r[ 1 ] === d.wir ), daheim = d.rest[ nr ][ 0 ] === d.wir;
	const staende = daheim ? [ '0:1', '2:1', '2:1' ] : [ '1:0', '1:2', '1:2' ];
	let fragen = 0;
	await p.route( /dct_spieltag=1/, ( r ) => {
		const st = staende[ Math.min( fragen++, 2 ) ];
		return r.fulfill( { json: { ...echt, daten: r.request().url().endsWith( echt.spur ) ? null : d, fest: { [ nr ]: st.split( ':' ).map( Number ) }, uhr: 'Stand der Prüfung', takt: fragen < 3 ? 60 : 0, html: echt.html.replace( /(<li class="ist-wir" data-paar="[^"]*" data-stand=")[^"]*/, `$1${ st }` ) } } );
	} );
	await p.route( BASIS + s, async ( r ) => { const a = await ( r.fetch ? r.fetch() : r.request().frame().page().request.fetch( r.request().url() ) ); await r.fulfill( { response: a, body: ( await a.text() ).replace( /&quot;takt&quot;:\d+/, '&quot;takt&quot;:60' ).replace( /(<li class="ist-wir" data-paar="[^"]*" data-stand=")[^"]*/, '$10:0' ) } ); } );
	await p.goto( BASIS + s, { waitUntil: 'load' } );
	const lies = async () => { await p.waitForFunction( () => ! document.querySelector( '[data-rechnet]' ) && ! document.querySelector( '[data-uhr]' ).hidden, null, { timeout: 25000 } ); await p.waitForTimeout( 3500 ); return p.evaluate( () => ( { ab: parseInt( document.querySelector( '[data-ab]' ).textContent.replace( /\D/g, '' ) ), neu: document.querySelectorAll( '.ist-neu.ist-wir' ).length, ansage: document.querySelector( '[data-ansage]' ).textContent } ) ); };
	const hinten = await lies();
	await p.clock.fastForward( 76000 );
	await p.waitForFunction( ( n ) => n, true );
	const vorn = await lies();
	await p.clock.fastForward( 76000 );
	await p.waitForTimeout( 500 );
	const vorbei = fragen;
	await p.clock.fastForward( 300000 );
	await p.waitForTimeout( 300 );
	melde( hinten.neu === 1 && vorn.neu === 1 && vorn.ansage.length > 5, `${ s }: Ein Tor wird hervorgehoben und angesagt` );
	melde( vorn.ab < hinten.ab, `${ s }: Rechnet mit dem Spielstand (hinten ${ hinten.ab }, vorn ${ vorn.ab } von 100)` );
	melde( vorbei === 3 && fragen === 3, `${ s }: Fragt einmal je Minute und hört nach dem Abpfiff auf (${ fragen })` );
	await p.close();
}
for ( const s of liste( 'POKAL' ) ) {
	const p = await seite( { viewport: { width: 1280, height: 900 } } );
	await p.goto( BASIS + s, { waitUntil: 'load' } );
	const lies = () => p.evaluate( () => { const t = ( q ) => document.querySelector( `.jahre__karte ${ q }` ).textContent.trim(); return [ t( '[data-jahr]' ), t( '[data-dfb]' ), t( '[data-wett]' ), t( '[data-europa]' ), document.querySelector( '.jahre input' ).getAttribute( 'aria-valuetext' ) ]; } );
	melde( await p.evaluate( () => [ ...document.querySelectorAll( '.endspiele li' ) ].every( ( li ) => li.innerText.includes( li.matches( '.ist-titel' ) ? 'Gewonnen' : 'Verloren' ) ) ), `${ s }: Bei jedem Endspiel steht, wie es ausging, nicht nur als Farbe` );
	const vor = await lies();
	await p.focus( '.jahre input' );
	await p.keyboard.press( 'ArrowRight' );
	await p.keyboard.press( 'ArrowRight' );
	const nach = await lies();
	melde( vor[ 0 ] === '1972/73' && nach[ 0 ] === '1974/75' && /^UEFA-\u2060?Cup-Sieger/.test( nach[ 3 ] ) && nach[ 4 ].includes( '1974/75' ) && /UEFA-\u2060?Cup-Sieger/.test( nach[ 4 ] ), `${ s }: Regler zeigt die Spielzeit (${ nach.slice( 0, 4 ).join( ', ' ) })` );
	await p.keyboard.press( 'Home' );
	const erste = await lies();
	melde( erste[ 0 ] === '1965/66' && erste[ 3 ] === 'Nicht dabei', `${ s }: Ohne Europapokal steht „Nicht dabei“ da` );
	await p.goto( `${ BASIS }${ s }#g-real-madrid`, { waitUntil: 'load' } );
	await p.evaluate( () => { location.hash = ''; location.hash = 'g-real-madrid'; } );
	await p.waitForFunction( () => document.getElementById( 'g-real-madrid' ).open, null, { timeout: 5000 } ).catch( () => {} );
	await p.waitForTimeout( 200 );
	const auf = await p.evaluate( () => { const d = document.getElementById( 'g-real-madrid' ), r = d.getBoundingClientRect(); return [ d.open, d.querySelectorAll( 'li' ).length, r.top >= 0 && r.top < innerHeight ]; } );
	melde( auf[ 0 ] && auf[ 1 ] === 6 && auf[ 2 ], `${ s }: Link zu einem Gegner klappt seine Spiele auf (${ auf.join( ', ' ) })` );
	await p.close();
}
for ( const s of liste( 'DUELLE' ) ) {
	const p = await seite( { viewport: { width: 320, height: 640 } } );
	await p.goto( BASIS + s, { waitUntil: 'load' } );
	const namen = () => p.evaluate( () => [ ...document.querySelectorAll( '.duelle-alle__liste b' ) ].map( ( b ) => b.textContent ) );
	const vorher = await namen();
	await p.click( '[data-sort="q"]' );
	const q = await namen();
	await p.click( '[data-sort="abc"]' );
	const abc = await namen();
	melde( vorher.length > 62 && vorher[ 0 ] === 'Bayern' && q[ 0 ] === 'Bielefeld' && abc[ 0 ] === '1860 München' && abc.at( -1 ) === 'Wuppertal' && new Set( [ ...vorher, ...q, ...abc ] ).size === vorher.length, `${ s }: Sortieren nach Spielen, Bilanz und Alphabet (${ vorher[ 0 ] }, ${ q[ 0 ] }, ${ abc[ 0 ] })` );
	await p.click( '[data-sort="q"]' );
	const strich = await p.evaluate( () => { const z = [ ...document.querySelectorAll( '.duelle-alle__liste ol li' ) ], i = z.findIndex( ( l ) => l.classList.contains( 'ist-strich' ) ); return [ z.slice( 0, i ).every( ( l ) => +l.dataset.n >= 20 ), z.slice( i ).every( ( l ) => +l.dataset.n < 20 ), i, document.querySelector( '[data-hinweis]' ).hidden ]; } );
	melde( strich[ 0 ] && strich[ 1 ] && strich[ 2 ] > 0 && ! strich[ 3 ], `${ s }: Unter dem Strich stehen nur Gegner mit weniger als 20 Spielen (${ strich[ 2 ] } darüber)` );
	await p.click( '.duelle-alle__liste a[href*="bayern"]' );
	await p.waitForLoadState( 'load' );
	const r = await p.evaluate( () => ( { zahlen: [ ...document.querySelectorAll( '.gegen__balken i' ) ].map( ( i ) => +i.textContent ), felder: [ 's', 'u', 'n' ].map( ( a ) => document.querySelectorAll( `.gegen__feld .ist-${ a }` ).length ), liste: document.querySelectorAll( '.gegen__alle li' ).length, eng: [ ...document.querySelectorAll( '.gegen__feld b' ) ].filter( ( b ) => b.scrollWidth > b.clientWidth + 1 ).length } ) );
	melde( r.zahlen.join() === r.felder.join() && r.liste === r.zahlen.reduce( ( a, b ) => a + b ) && ! r.eng, `${ s }: Balken, Kästchen und Liste stimmen überein (${ r.zahlen.join( ', ' ) })` );
	await p.locator( '.gegen__feld b', { hasText: '4:2' } ).click();
	const k = await p.evaluate( () => { const e = document.querySelector( '.gegen__karte' ), z = document.querySelector( '.gegen__feld .ist-da' ).getBoundingClientRect(); return [ e.innerText, e.getBoundingClientRect().bottom <= z.top + 1, document.querySelectorAll( '.gegen__feld .ist-da' ).length ]; } );
	melde( /4:2/.test( k[ 0 ] ) && /1985/.test( k[ 0 ] ) && k[ 1 ] && k[ 2 ] === 1, `${ s }: Angetipptes Spiel steht oben und verdeckt nichts (${ k[ 0 ].replace( /\s+/g, ' ' ).slice( 0, 60 ) })` );
	await p.close();
}
// Deine Elf: elf Plätze besetzen, Formation wechseln, tauschen, neu laden. Nichts überdeckt sich.
for ( const s of liste( 'ELF' ) ) {
	const p = await seite( { viewport: { width: 320, height: 640 } } );
	await p.goto( BASIS + s, { waitUntil: 'load' } );
	const steht = () => p.evaluate( () => location.hash.split( '_' )[ 1 ]?.split( '.' ) || [] ), frage = () => p.evaluate( () => document.querySelector( '#elf-wer' ).textContent );
	const erste = await frage();
	for ( let i = 0; i < 11; i++ ) await p.click( '[data-passend] li:not(:has(small)) button' );
	const elf = await steht();
	melde( erste === 'Wer spielt im Tor?' && new Set( elf ).size === 11 && ! elf.includes( '0' ) && await p.isVisible( '[data-bild]' ) && ! await p.isVisible( '#elf-wer' ), `${ s }: Elf Plätze nacheinander besetzt (${ elf.join( ', ' ) })` );
	const eng = [];
	for ( const f of await p.evaluate( () => [ ...document.querySelectorAll( '[data-formation]' ) ].map( ( k ) => k.dataset.formation ) ) ) {
		await p.click( `[data-formation="${ f }"]` );
		await p.waitForTimeout( 600 );
		const n = await steht(), eck = await p.evaluate( () => {
			const r = [ ...document.querySelectorAll( '.elf__feld li' ) ].flatMap( ( li, i ) => [ ...li.querySelectorAll( 'i, b, img:not([hidden])' ) ].map( ( e ) => [ i, e.getBoundingClientRect() ] ) ), f = document.querySelector( '.elf__feld' ).getBoundingClientRect();
			return r.filter( ( [ i, a ] ) => a.left < f.left - 1 || a.right > f.right + 1 || a.bottom > f.bottom + 1 || r.some( ( [ j, c ] ) => i < j && a.left < c.right - 2 && c.left < a.right - 2 && a.top < c.bottom - 2 && c.top < a.bottom - 2 ) ).length;
		} );
		if ( eck || n[ 0 ] !== elf[ 0 ] || new Set( n ).size !== 11 ) eng.push( `${ f }: ${ eck } ${ n }` );
	}
	melde( ! eng.length, `${ s }: In jeder Formation stehen alle elf, der Torwart im Tor, nichts überdeckt sich ${ eng.join( '; ' ) }` );
	const kopf = await p.evaluate( () => {
		const soll = new Map( [ ...document.querySelectorAll( '.elf__kader [data-nr]' ) ].map( ( l ) => [ l.dataset.nr, l.dataset.kopf || '' ] ) );
		return [ ...document.querySelectorAll( '.elf__feld li' ) ].filter( ( l ) => { const b = l.querySelector( 'img' ); return ( b.hidden ? '' : b.src ) !== soll.get( l.querySelector( 'i' ).textContent ) || ( ! b.hidden && ! b.complete ); } ).length;
	} );
	melde( ! kopf, `${ s }: Wer ein Porträt hat, steht damit auf dem Feld` );
	const vor = await steht();
	await p.click( '[data-platz="1"]' );
	await p.click( `.elf__wahl [data-wer="${ vor[ 2 ] }"]` );
	const nach = await steht();
	melde( nach[ 1 ] === vor[ 2 ] && nach[ 2 ] === vor[ 1 ], `${ s }: Zwei Spieler tauschen die Plätze` );
	await p.reload( { waitUntil: 'load' } );
	melde( JSON.stringify( await steht() ) === JSON.stringify( nach ) && await p.evaluate( ( n ) => [ ...document.querySelectorAll( '.elf__feld i' ) ].map( ( i ) => i.textContent ).join() === n.join(), nach ), `${ s }: Der Link bringt dieselbe Elf zurück` );
	const link = await p.evaluate( () => location.hash ), q = await seite( { viewport: { width: 390, height: 844 } } );
	await q.goto( BASIS + s + link, { waitUntil: 'load' } );
	const kam = await q.textContent( '#elf-steht' );
	await q.click( '[data-neu]' );
	melde( kam === 'Diese Elf hat dir jemand geschickt' && await q.textContent( '#elf-wer' ) === 'Wer spielt im Tor?' && await p.textContent( '#elf-steht' ) === 'Deine Elf steht', `${ s }: Eine Elf aus einem Link gehört jemand anderem` );
	// Im Winter geht oft jemand: Dann sagt die Seite, dass die Elf geschickt wurde und wer fehlt.
	await q.goto( BASIS + s + '?weg' + link.replace( /_(\d+)\./, '_998.' ), { waitUntil: 'load' } );
	const luecke = await q.textContent( '[data-luecke]' ), wen = await q.textContent( '#elf-wer' );
	await q.click( '[data-passend] li:not(:has(small)) button' );
	melde( /geschickt\. Einer davon ist nicht mehr im Kader/.test( luecke ) && wen === 'Wer spielt im Tor?' && ! await q.isVisible( '[data-luecke]' ) && await q.textContent( '#elf-steht' ) === 'Deine Elf steht', `${ s }: Fehlt in einer geschickten Elf jemand, steht das dabei (${ luecke })` );
	// Quer auf dem Handy liegen fünf Reihen eng übereinander.
	await q.setViewportSize( { width: 844, height: 390 } );
	const quer = [];
	for ( const f of await q.evaluate( () => [ ...document.querySelectorAll( '[data-formation]' ) ].map( ( k ) => k.dataset.formation ) ) ) {
		await q.click( `[data-formation="${ f }"]` );
		await q.waitForTimeout( 600 );
		const n = await q.evaluate( () => { const r = [ ...document.querySelectorAll( '.elf__feld li' ) ].map( ( li ) => [ li.querySelector( 'b' ).getBoundingClientRect(), ( li.querySelector( 'img:not([hidden])' ) || li.querySelector( 'i' ) ).getBoundingClientRect() ] ); return r.filter( ( [ a ], i ) => r.some( ( [ , c ], j ) => i !== j && a.left < c.right - 1 && c.left < a.right - 1 && a.top < c.bottom - 1 && c.top < a.bottom - 1 ) ).length; } );
		if ( n ) quer.push( `${ f }: ${ n }` );
	}
	melde( ! quer.length, `${ s }: Im Querformat verdeckt kein Name den Kopf eines anderen ${ quer.join( '; ' ) }` );
	await q.close();
	await p.click( '[data-bild]' );
	await p.waitForSelector( 'dialog[open] img[src^="blob:"]' );
	melde( ( await p.getAttribute( 'dialog img', 'alt' ) ).split( ',' ).length === 12, `${ s }: Bild zum Teilen mit allen Namen` );
	await p.close();
}
// Jahrhundertelf: einen Spieler suchen und tauschen, Zeit eingrenzen, Formation wechseln, Link, zurück auf 2000, Bild.
for ( const s of liste( 'JELF' ) ) {
	const p = await seite( { viewport: { width: 320, height: 640 } } );
	await p.goto( BASIS + s, { waitUntil: 'load' } );
	const lies = () => p.evaluate( () => ( { titel: document.querySelector( '[data-titel]' ).textContent, namen: [ ...document.querySelectorAll( '[data-leute] a' ) ].map( ( a ) => a.textContent ), feld: [ ...document.querySelectorAll( '.jelf__feld b' ) ].map( ( b ) => b.textContent ), neu: document.querySelectorAll( '.jelf__feld .ist-neu' ).length, anker: location.hash, wahl: document.querySelector( '.jelf__wahl' ).checkVisibility(), da: document.activeElement.dataset.platz, zurueck: document.querySelector( '[data-zurueck]' ).checkVisibility() } ) );
	const erst = await lies();
	melde( erst.titel === 'Gewählt im Jahr 2000' && erst.feld.length === 11 && erst.namen.includes( 'Berti Vogts' ) && ! erst.anker && ! erst.neu && ! erst.wahl && ! erst.zurueck, `${ s }: Am Anfang steht die Elf von 2000` );
	await p.click( '[data-platz="4"]' );
	const auf = await p.evaluate( () => ( { frage: document.activeElement.textContent, wer: document.querySelector( '.jelf__wer' ).textContent, leute: [ ...document.querySelectorAll( '.jelf__leute small' ) ].map( ( e ) => e.textContent ), oben: document.querySelector( '#je-wahl' ).getBoundingClientRect().top } ) );
	melde( auf.frage === 'Wer spielt in der Abwehr?' && /Vogts/.test( auf.wer ) && auf.leute.length === 12 && ! auf.leute.some( ( l ) => /Sturm|Mittelfeld|Tor,/.test( l ) ), `${ s }: Ein Tipp auf Vogts zeigt zwölf Verteidiger (${ auf.leute[ 0 ] })` );
	await p.click( '[data-mehr]' );
	const alle = await p.locator( '[data-nimm]' ).count();
	await p.click( '[data-zeit]:nth-child(2)' );
	const frueh = await p.evaluate( () => [ ...document.querySelectorAll( '.jelf__leute small' ) ].map( ( e ) => e.textContent ) );
	melde( alle > 60 && frueh.length && frueh.length < alle, `${ s }: „Alle zeigen“ und die Zeit wirken (${ alle } Verteidiger, ${ await p.textContent( '[data-zeit]:nth-child(2)' ) }: ${ frueh.length } gezeigt)` );
	await p.keyboard.press( 'Escape' );
	const weg = await lies();
	await p.click( '[data-platz="4"]' );
	await p.fill( '#je-suche', 'netzer' );
	const schon = await p.textContent( '.jelf__leute' );
	await p.fill( '#je-suche', 'xyz' );
	melde( schon === 'Günter Netzer steht schon in deiner Elf.' && await p.textContent( '.jelf__leute' ) === 'Keinen gefunden.', `${ s }: Wer schon in der Elf steht, wird bei der Suche genannt` );
	await p.fill( '#je-suche', 'jantschke' ); // Hinten ist noch „bis 1979“ gewählt, die Suche geht trotzdem durch alle Jahre.
	await p.click( '[data-nimm]' );
	const einer = await lies();
	melde( ! weg.wahl && weg.da === '4' && weg.titel === erst.titel && einer.titel === 'Deine Jahrhundertelf' && einer.feld[ 4 ] === 'Jantschke' && einer.neu === 1 && einer.da === '4' && /^#4-4-2_/.test( einer.anker ) && einer.zurueck, `${ s }: Escape lässt alles stehen, die Suche tauscht einen (${ einer.feld.join( ', ' ) })` );
	const eng = [];
	for ( const f of await p.evaluate( () => [ ...document.querySelectorAll( '[data-formation]' ) ].map( ( k ) => k.dataset.formation ).reverse() ) ) {
		await p.click( `[data-formation="${ f }"]` );
		await p.waitForTimeout( 600 );
		const n = await lies(), eck = await p.evaluate( () => {
			const r = [ ...document.querySelectorAll( '.jelf__feld li' ) ].flatMap( ( li, i ) => [ ...li.querySelectorAll( 'i, .gesicht, b' ) ].map( ( e ) => [ i, e.getBoundingClientRect() ] ) ), f = document.querySelector( '.jelf__feld' ).getBoundingClientRect();
			return r.filter( ( [ i, a ] ) => a.left < f.left - 1 || a.right > f.right + 1 || a.bottom > f.bottom + 1 || a.top < f.top - 1 || r.some( ( [ j, c ] ) => i < j && a.left < c.right - 1 && c.left < a.right - 1 && a.top < c.bottom - 1 && c.top < a.bottom - 1 ) ).length;
		} );
		if ( eck || n.feld[ 0 ] !== 'Kleff' || new Set( n.feld ).size !== 11 ) eng.push( `${ f }: ${ eck } ${ n.feld }` );
	}
	melde( ! eng.length, `${ s }: In jeder Formation stehen alle elf, Kleff im Tor, nichts überdeckt sich ${ eng.join( '; ' ) }` );
	const vor = await lies();
	await p.reload( { waitUntil: 'load' } );
	const nach = await lies(), q = await seite( { viewport: { width: 390, height: 844 } } );
	await q.goto( BASIS + s + vor.anker, { waitUntil: 'load' } );
	const fremd = await q.evaluate( () => [ document.querySelector( '[data-titel]' ).textContent, document.querySelector( '[data-summe]' ).textContent ] );
	await q.click( '[data-zurueck]' );
	melde( nach.feld.join() === vor.feld.join() && nach.titel === 'Deine Jahrhundertelf' && fremd[ 0 ] === 'Diese Elf hat dir jemand geschickt' && /^Einer ist anders/.test( fremd[ 1 ] ) && await q.textContent( '[data-titel]' ) === 'Gewählt im Jahr 2000' && ! await q.evaluate( () => location.hash ), `${ s }: Neu laden behält die Elf, ein Link gehört jemand anderem, „zurück“ holt das Jahr 2000` );
	await q.goto( BASIS + s + '#4-4-2_aa.bb', { waitUntil: 'load' } );
	melde( await q.textContent( '[data-titel]' ) === 'Gewählt im Jahr 2000', `${ s }: Ein kaputter Link zeigt die Elf von 2000` );
	await q.close();
	await p.click( '[data-bild]' );
	await p.waitForSelector( 'dialog[open] img[src^="blob:"]' );
	melde( ( await p.getAttribute( 'dialog img', 'alt' ) ).split( ',' ).length === 12, `${ s }: Bild zum Teilen mit allen Namen` );
	if ( process.env.JELFBILD ) await p.locator( 'dialog img' ).evaluate( async ( i ) => { const r = new FileReader(), x = await ( await fetch( i.src ) ).blob(); return new Promise( ( ja ) => { r.onload = () => ja( r.result ); r.readAsDataURL( x ); } ); } ).then( async ( u ) => ( await import( 'node:fs' ) ).writeFileSync( process.env.JELFBILD, Buffer.from( u.split( ',' )[ 1 ], 'base64' ) ) );
	await p.close();
}
// Titelrennen: Das Skript rechnet wie der Server, das Rennen läuft und hält an, Regler, drei Punkte, Link, Knopf bei der Geschichte, Bild.
for ( const s of liste( 'RENNEN' ) ) {
	const p = await seite( { viewport: { width: 360, height: 640 } } );
	await p.addInitScript( () => { const a = window.setTimeout; window.setTimeout = ( f, t, ...r ) => a( f, t >= 600 ? t / 12 : t, ...r ); } );
	await p.goto( BASIS + s, { waitUntil: 'load' } );
	const glatt = ( t ) => t.replace( /&nbsp;|[\s\u00a0]+/g, ' ' );
	const lies = async () => { const d = await p.evaluate( () => ( { wann: document.querySelector( '.rennen__wann' ).textContent, stand: document.querySelector( '#r-stand' ).textContent, spiel: document.querySelector( '.rennen__spiel' ).innerHTML, bahn: document.querySelector( '.rennen__tafel' ).innerHTML, zeit: document.querySelector( '.rennen__wo' ).innerHTML, regler: document.querySelector( '.rennen__lauf input' ).value, sagt: document.querySelector( '.rennen__lauf input' ).getAttribute( 'aria-valuetext' ), los: document.querySelector( '[data-los]' ).textContent, anker: location.hash, da: document.querySelectorAll( '.rennen__bild .ist-da' ).length, kommt: document.querySelectorAll( '.rennen__bild .ist-kommt' ).length, status: document.querySelector( '.rennen__status' ).textContent } ) ); return Object.fromEntries( Object.entries( d ).map( ( [ k, v ] ) => [ k, typeof v === 'string' ? glatt( v ) : v ] ) ); };
	const roh = glatt( await ( await fetch( BASIS + s ) ).text() ), teil = ( r ) => roh.match( r )?.[ 1 ].trim();
	const erst = await lies();
	melde( erst.bahn === teil( /class="rennen__tafel">(.*?)<\/div>/ ) && erst.zeit === teil( /class="rennen__wo">(.*?)<\/div>/ ) && erst.spiel === teil( /class="rennen__spiel">(.*?)<\/p>/ ) && ! erst.anker, `${ s }: Das Skript zeichnet dasselbe wie der Server (${ erst.stand })` );
	const gleich = await p.evaluate( async () => {
		const kurve = ( w ) => [ ...w.querySelectorAll( '.rennen__kurve i' ) ].map( ( i ) => i.className.split( ' ' )[ 0 ] + i.style.getPropertyValue( '--v' ) ).join(), falsch = [];
		const zeilen = [ ...document.querySelectorAll( '.rennen__drei tbody tr' ) ], namen = ( e, w ) => [ ...e.querySelectorAll( w ) ], drei = document.querySelector( '[data-drei]' );
		for ( const [ x, k ] of [ ...document.querySelectorAll( '[data-jahr]' ) ].entries() ) {
			k.click();
			if ( kurve( document.querySelector( '.rennen__bild' ) ) !== kurve( document.querySelectorAll( '.rennen__jahr' )[ x ] ) ) falsch.push( `${ k.textContent } Säulen` );
			for ( const z of [ 0, 1 ] ) {
				drei.checked = !! z; drei.dispatchEvent( new Event( 'change' ) );
				const soll = namen( zeilen[ x ].querySelectorAll( 'td' )[ z ], 'span' ).map( ( e ) => e.firstChild.textContent.trim() + e.querySelector( 'b' ).textContent ), ist = namen( document, '.rennen__bahn li' ).slice( 0, soll.length ).map( ( e ) => e.querySelector( 'b' ).textContent + e.querySelector( '.rennen__punkte' ).firstChild.textContent );
				if ( soll.join() !== ist.join() ) falsch.push( `${ k.textContent } ${ z + 2 } Punkte: ${ ist } statt ${ soll }` );
			}
			drei.checked = false; drei.dispatchEvent( new Event( 'change' ) );
		}
		return falsch;
	} );
	melde( ! gleich.length, `${ s }: Alle Jahre mit zwei und drei Punkten wie auf dem Server ${ gleich.join( '; ' ) }` );
	await p.locator( '.rennen__lauf input' ).focus();
	await p.keyboard.press( 'Home' ); await p.keyboard.press( 'ArrowRight' );
	const zwei = await lies();
	melde( zwei.regler === '2' && /nach 2 Spielen/.test( zwei.wann ) && /^2\. Spiel, .+: .+, .+/.test( zwei.sagt ) && /^#\d{4}-\d\d&spiel=2$/.test( zwei.anker ) && zwei.da === 1 && zwei.kommt === 32 && zwei.los === 'Weiter laufen lassen', `${ s }: Der Regler geht mit den Pfeiltasten (${ zwei.sagt })` );
	await p.click( '[data-los]' );
	await p.waitForFunction( () => +document.querySelector( '.rennen__lauf input' ).value > 5 );
	await p.click( '[data-los]' );
	const halt = await lies(); await p.waitForTimeout( 250 );
	melde( halt.regler === ( await lies() ).regler && halt.los === 'Weiter laufen lassen' && halt.anker.endsWith( `&spiel=${ halt.regler }` ), `${ s }: Das Rennen läuft los und hält an (${ halt.regler }. Spiel)` );
	const q = await seite( { viewport: { width: 1280, height: 800 } } );
	await q.goto( BASIS + s + halt.anker + '&punkte=3', { waitUntil: 'load' } );
	melde( await q.inputValue( '.rennen__lauf input' ) === halt.regler && await q.isChecked( '[data-drei]' ), `${ s }: Der Link zeigt denselben Stand` );
	await q.goto( 'about:blank' ); await q.goto( BASIS + s + '#1234-35&spiel=99', { waitUntil: 'load' } );
	melde( glatt( await q.textContent( '#r-stand' ) ) === erst.stand, `${ s }: Ein kaputter Link zeigt den Anfang` );
	await q.close();
	await p.click( '[data-lauf="1977"]' );
	await p.waitForFunction( () => document.querySelector( '.rennen__status' ).textContent !== '' );
	const ende = await lies();
	melde( /^1977\/78 nach 34/.test( ende.wann ) && ende.status === `Die Saison 1977/78 ist zu Ende: ${ ende.stand }.` && ende.los === 'Rennen starten' && ende.anker === '#1977-78' && await p.evaluate( () => document.activeElement === document.querySelector( '[data-los]' ) ), `${ s }: Der Knopf bei der Geschichte lässt das Rennen bis zum Ende laufen (${ ende.status })` );
	await p.click( '[data-bild]' );
	await p.waitForSelector( 'dialog[open] img[src^="blob:"]' );
	melde( /1977\/78/.test( await p.getAttribute( 'dialog img', 'alt' ) ), `${ s }: Bild zum Teilen` );
	if ( process.env.RENNENBILD ) await p.locator( 'dialog img' ).evaluate( async ( i ) => { const r = new FileReader(), x = await ( await fetch( i.src ) ).blob(); return new Promise( ( ja ) => { r.onload = () => ja( r.result ); r.readAsDataURL( x ); } ); } ).then( async ( u ) => ( await import( 'node:fs' ) ).writeFileSync( process.env.RENNENBILD, Buffer.from( u.split( ',' )[ 1 ], 'base64' ) ) );
	melde( await p.evaluate( () => localStorage.length + sessionStorage.length + document.cookie.length ) === 0, `${ s }: Im Browser bleibt nichts liegen` );
	await p.close();
}
// Ewige Tabelle: Das Skript zeichnet dasselbe wie der Server, Verein wählen auf beiden Wegen, Link, Umsortieren, Bild.
for ( const s of liste( 'EWIG' ) ) {
	const p = await seite( { viewport: { width: 360, height: 640 } } );
	await p.goto( BASIS + s, { waitUntil: 'load' } );
	const lies = ( q = p ) => q.evaluate( () => ( { titel: document.querySelector( '#e-stand' ).textContent, text: document.querySelector( '.ewig__text' ).textContent, wahl: document.querySelector( '#e-wer' ).value, knopf: [ ...document.querySelectorAll( '.ewig__namen [aria-pressed="true"]' ) ].map( ( b ) => b.dataset.wer ).join(), linie: [ ...document.querySelectorAll( '.ewig__linien path' ) ].slice( -2 ).map( ( w ) => w.dataset.weg + w.classList ).join(), saeulen: document.querySelector( '.ewig__saeulenfeld' ).innerHTML, duell: document.querySelector( '[data-duell]' )?.getAttribute( 'href' ), anker: location.hash } ) );
	const vorher = await lies();
	await p.selectOption( '#e-wer', 'hsv' );
	const hsv = await lies();
	melde( / dem HSV$/.test( hsv.titel ) && hsv.knopf === 'hsv' && hsv.anker === '#hsv' && /^hsvist-gegner,gladbachist-gladbach$/.test( hsv.linie ) && /\/duelle\/hsv\/|duell=hsv/.test( hsv.duell ?? '/duelle/hsv/' ), `${ s }: Auswahl zeigt den HSV (${ hsv.titel })` );
	// Die Schreibregeln setzen auf dem Server geschützte Leerzeichen.
	const glatt = ( t ) => String( t ).replace( /[\s\u00a0\u2060]+/g, ' ' );
	await p.click( '[data-wer="koeln"]' );
	const koeln = await lies();
	melde( koeln.anker === '#koeln' && koeln.wahl === 'koeln' && [ 'titel', 'text', 'saeulen', 'linie', 'duell' ].every( ( x ) => glatt( koeln[ x ] ) === glatt( vorher[ x ] ) ), `${ s }: Tipp auf Köln zeigt dasselbe wie der Server (${ koeln.titel })` );
	const q = await seite( { viewport: { width: 1280, height: 800 } } );
	await q.goto( BASIS + s + '#tasmania-berlin', { waitUntil: 'load' } );
	const tas = await lies( q );
	melde( /vor Tasmania Berlin$/.test( tas.titel ) && tas.knopf === '' && tas.wahl === 'tasmania-berlin', `${ s }: Der Link zeigt auch einen Verein, der nicht im Bild steht` );
	await q.goto( 'about:blank' ); await q.goto( BASIS + s + '#toString', { waitUntil: 'load' } );
	melde( ( await lies( q ) ).titel === vorher.titel, `${ s }: Ein kaputter Link zeigt den Anfang` );
	await q.close();
	const spalte = ( n ) => p.evaluate( ( n ) => [ ...document.querySelectorAll( '[data-tafel] tbody tr' ) ].map( ( z ) => +z.cells[ n ].dataset.w ), n ), faellt = ( l ) => l.every( ( x, i ) => ! i || x <= l[ i - 1 ] );
	melde( faellt( await spalte( 5 ) ), `${ s }: Die Tabelle steht nach Punkten` );
	await p.click( '[data-tafel] th:last-child button' );
	melde( faellt( await spalte( 6 ) ) && await p.evaluate( () => document.querySelectorAll( '[data-tafel] [aria-sort]' ).length === 1 && document.querySelector( '[data-tafel] tbody tr' ).cells[ 0 ].textContent === '1' ), `${ s }: Nach Punkten je Spiel sortiert` );
	await p.click( '[data-bild]' );
	await p.waitForSelector( 'dialog[open] img[src^="blob:"]' );
	melde( /Köln/.test( await p.getAttribute( 'dialog img', 'alt' ) ), `${ s }: Bild zum Teilen` );
	if ( process.env.EWIGBILD ) await p.locator( 'dialog img' ).evaluate( async ( i ) => { const r = new FileReader(), x = await ( await fetch( i.src ) ).blob(); return new Promise( ( ja ) => { r.onload = () => ja( r.result ); r.readAsDataURL( x ); } ); } ).then( async ( u ) => ( await import( 'node:fs' ) ).writeFileSync( process.env.EWIGBILD, Buffer.from( u.split( ',' )[ 1 ], 'base64' ) ) );
	melde( await p.evaluate( () => localStorage.length + sessionStorage.length + document.cookie.length ) === 0, `${ s }: Im Browser bleibt nichts liegen` );
	await p.close();
}
// Volle Hütte: Das Skript zeigt dasselbe wie der Server, Regler, Tasten, vollstes und leerstes Spiel, Umzug, Abspielen, Link, Bild.
for ( const s of liste( 'HUETTE' ) ) {
	const p = await seite( { viewport: { width: 360, height: 640 } } );
	const glatt = ( t ) => String( t ).replaceAll( '\u2060', '' ).replace( /[\s\u00a0]+/g, ' ' ).trim();
	const lies = ( q = p ) => q.evaluate( () => { const t = ( x ) => document.querySelector( `[data-zeigt="${ x }"]` ).textContent, f = [ ...document.querySelectorAll( '.huette__stadion figure' ) ].findIndex( ( x ) => ! x.hidden ); return { jahr: t( 't' ), zahl: t( 'n' ), was: t( 'was' ), satz: t( 's' ), stadion: f, punkte: document.querySelectorAll( '.huette__stadion .huette__voll' )[ f ].getAttribute( 'd' ), saeule: [ ...document.querySelectorAll( '.huette__saeulen path' ) ].findIndex( ( x ) => x.classList.contains( 'ist-da' ) ), regler: +document.querySelector( '.huette__feld input' ).value, anker: location.hash }; } );
	const hell = ( x ) => x.punkte.split( 'M' ).length - 1;
	const ohne = await seite( { viewport: { width: 360, height: 640 }, javaScriptEnabled: false } );
	await ohne.goto( BASIS + s );
	const server = await lies( ohne ).catch( () => null );
	await ohne.close();
	await p.goto( BASIS + s, { waitUntil: 'load' } );
	const da = await lies();
	if ( server ) melde( Object.keys( da ).every( ( k ) => glatt( da[ k ] ) === glatt( server[ k ] ) ), `${ s }: Das Skript zeigt dasselbe wie der Server (${ Object.keys( da ).filter( ( k ) => glatt( da[ k ] ) !== glatt( server[ k ] ) ).join() || 'alles gleich' })` );
	await p.locator( '.huette__feld input' ).focus();
	await p.keyboard.press( 'ArrowRight' );
	await p.waitForTimeout( 900 );
	const eins = await lies();
	melde( eins.jahr === '1973/74' && eins.anker === '#1973' && eins.saeule === 8 && hell( eins ) === 220, `${ s }: Der Regler geht mit den Pfeiltasten, das Stadion füllt sich (${ eins.jahr }, ${ hell( eins ) } Punkte)` );
	await p.click( '[data-schritt="-1"]' );
	await p.click( '[data-was="l"]' );
	await p.waitForTimeout( 500 );
	const leer = await lies();
	melde( leer.jahr === '1972/73' && leer.zahl === '8.000' && glatt( leer.was ) === 'Zuschauer beim 3:4 gegen Stuttgart am 9. Juni 1973' && hell( leer ) === 80, `${ s }: Leerstes Spiel (${ leer.was })` );
	await p.click( '[data-was="v"]' );
	melde( ( await lies() ).zahl === '34.500', `${ s }: Vollstes Spiel` );
	await p.goto( 'about:blank' );
	await p.goto( `${ BASIS }${ s }#2020` );
	const corona = await lies();
	melde( corona.stadion === 1 && corona.zahl === '628' && hell( corona ) === 6 && await p.locator( '[data-was="v"]' ).isDisabled(), `${ s }: Link auf 2020/21 zeigt den Borussia-Park mit sechs Punkten` );
	await p.click( '[data-spielen]' );
	await p.waitForTimeout( 1000 );
	await p.click( '[data-spielen]' );
	const lauf = await lies();
	await p.waitForTimeout( 900 );
	melde( lauf.regler > 55 && ( await lies() ).regler === lauf.regler && await p.locator( '[data-spielen]' ).textContent() === 'Alle Saisons abspielen', `${ s }: Abspielen und Anhalten (${ lauf.jahr })` );
	await p.click( '[data-bild]' );
	melde( await p.locator( 'dialog[open] img' ).first().waitFor( { timeout: 8000 } ).then( () => true, () => false ), `${ s }: Bild zum Teilen` );
	melde( await p.evaluate( () => Object.keys( localStorage ).length + Object.keys( sessionStorage ).length ) === 0, `${ s }: Im Browser bleibt nichts gespeichert` );
	await p.close();
}
// Heißt einer wie du: Namen eintippen, ähnliche Namen, Familien, Nachnamen, Frauen, Leertreffer, Link, Bild. Nichts davon darf den Browser verlassen.
for ( const s of liste( 'NAMEN' ) ) {
	const p = await seite( { viewport: { width: 360, height: 640 } } );
	const glatt = ( t ) => String( t ).replaceAll( '\u2060', '' ).replace( /[\s\u00a0]+/g, ' ' ).trim();
	const lies = () => p.evaluate( () => { const e = document.querySelector( '.heisst__ergebnis' ); return e.hidden ? null : { titel: e.querySelector( 'h2' ).textContent, teile: [ ...e.querySelectorAll( 'h3' ) ].map( ( x ) => x.textContent ).join(), leute: [ ...e.querySelectorAll( '.heisst__leute li > div > :first-child' ) ].map( ( x ) => x.textContent ).join(), formen: [ ...e.querySelectorAll( '.heisst__formen b' ) ].map( ( x ) => x.textContent ).join(), text: e.textContent, wege: [ ...e.querySelectorAll( '.heisst__leute a' ) ].map( ( a ) => a.pathname + a.search ).join(), wand: document.querySelectorAll( '.heisst__wand .ist-treffer' ).length }; } );
	const tipp = async ( n ) => { await p.fill( '#h-name', n ); const r = await lies(); return r && { ...r, titel: glatt( r.titel ), text: glatt( r.text ) }; };
	const raus = [];
	await p.goto( BASIS + s, { waitUntil: 'load' } );
	p.on( 'request', ( r ) => raus.push( r.url() ) );
	melde( await lies() === null, `${ s }: Ohne Namen steht kein Ergebnis da` );
	const thomas = await tipp( 'thomas' );
	melde( /^Du heißt wie (\S+) Gladbacher\.$/.test( thomas.titel ) && thomas.leute.split( ',' ).length >= 12 && thomas.wege.includes( 'thomas-eichin' ) && thomas.wand >= 1 && thomas.wand < 4, `${ s }: Ein häufiger Name (${ thomas.titel })` );
	const paare = [];
	for ( const [ a, b ] of [ [ 'Joerg', 'Jörg Stiel' ], [ 'Torsten', 'Thorsten Albustin' ], [ 'Ralph', 'Ralf Bödeker' ], [ 'Günther', 'Günter Netzer' ], [ 'Stephan', 'Stefan Effenberg' ], [ 'Marko', 'Marco Reus' ] ] ) if ( ! ( await tipp( a ) ).leute.includes( b ) ) paare.push( `${ a } findet ${ b } nicht` );
	melde( ! paare.length, `${ s }: Gleich klingende Namen finden sich (${ paare.join() || 'alle sechs' })` );
	const petra = await tipp( 'Petra' ), ben = await tipp( 'Ben' );
	melde( petra.titel === 'So hieß noch kein Gladbacher.' && petra.teile.startsWith( 'Aber ' ) && petra.formen.includes( 'Peter' ) && petra.text.includes( 'Petra ist die weibliche Form von Peter.' ) && ben.text.includes( 'Ben kommt von Benjamin.' ), `${ s }: Verwandte Namen (${ petra.teile })` );
	const nach = await tipp( 'ter Stegen' ), ganz = await tipp( 'Peter Nielsen' ), christina = await tipp( 'Christina' ), anna = await tipp( 'Anna' );
	melde( nach.titel === 'Mit Nachnamen heißt du wie ein Gladbacher.' && nach.leute === 'Marc-André ter Stegen' && ganz.titel === 'So heißt schon einer.' && ganz.leute.startsWith( 'Peter Nielsen,' ), `${ s }: Nachname und ganzer Name (${ nach.leute }, ${ ganz.titel })` );
	const wer = async ( n ) => { const r = await tipp( n ); return `${ r.titel } ${ r.leute }`; };
	const schief = [];
	for ( const [ n, soll ] of [ [ 'Hans Jörg', /^Du heißt wie ein Gladbacher\. Hans-Jörg Criens,/ ], [ 'Karl Heinz', /^Du heißt wie ein Gladbacher\. Karl-Heinz Mülhausen,Karlheinz Pflipsen/ ], [ 'Karlheinz', /^Du heißt wie ein Gladbacher\. Karlheinz Pflipsen,Karl-Heinz Mülhausen/ ], [ 'Olli', /^Du heißt fast wie .*Oliver Neuville/ ], [ 'Kalle', /^Du heißt fast wie .*Karl Del/ ], [ 'Borges', /^Mit Nachnamen .*Yvandro/ ], [ 'Stegen', /^Mit Nachnamen .*Marc-André/ ], [ 'Mueller', /^Mit Nachnamen .*Ludwig Müller/ ], [ 'Hans Klinkhammer', /^So heißt schon einer\./ ], [ 'Sarah', /^Du heißt wie Sarah Abu Sabbah und Sarah Schmitz\./ ] ] ) { const x = await wer( n ); if ( ! soll.test( x ) ) schief.push( `${ n }: ${ x.slice( 0, 60 ) }` ); }
	melde( ! schief.length, `${ s }: Doppelnamen, Rufnamen und halbe Nachnamen (${ schief.join( '; ' ) || 'alle zehn' })` );
	const jakob = await tipp( 'Jakob' ), michelle = await tipp( 'Michelle' ), laura = await tipp( 'Laura' );
	melde( jakob.text.includes( 'Auch dieser Name ist aus Jakob geworden.' ) && michelle.text.includes( 'Michelle ist die weibliche Form von Michael.' ) && /Von den Frauen kennen wir erst \d+ Namen\./.test( laura.text ) && ! laura.text.includes( 'frei' ), `${ s }: Die Sätze passen zur Zahl der Namen` );
	melde( christina.titel === 'Du heißt wie Christina Bellinghoven.' && christina.leute.startsWith( 'Christina Bellinghoven' ) && anna.titel === 'Du heißt fast wie Ana Leite.', `${ s }: Auch die Frauen zählen (${ christina.titel } ${ anna.titel })` );
	const leer = [ await tipp( 'Xaver' ), await tipp( 'Ali' ), await tipp( '' ) ];
	melde( leer[ 0 ].text.includes( 'Mit X fing überhaupt noch keiner an.' ) && leer[ 1 ].text.includes( 'Am nächsten kommt dir Uli' ) && leer[ 2 ] === null && await p.evaluate( () => document.querySelectorAll( '.heisst__wand .ist-treffer, .heisst__wand .ist-sippe' ).length ) === 0, `${ s }: Kein Treffer, und leer wird alles wieder wie vorher` );
	await p.fill( '#h-name', '<b>Jan</b>' );
	melde( await p.locator( '.heisst__ergebnis b' ).evaluateAll( ( l ) => l.every( ( x ) => x.closest( '.heisst__formen' ) || x.closest( 'li' ) ) ), `${ s }: Eingetippte Zeichen bleiben Text` );
	await p.click( '.heisst__proben [data-probe] >> nth=0' );
	melde( await p.inputValue( '#h-name' ) === 'Jan' && ( await lies() ).titel.includes( 'Gladbacher' ), `${ s }: Ein Beispiel antippen` );
	await p.locator( '.heisst__wand [data-name="Berti"], .heisst__wand [data-name="Rainer"]' ).first().click();
	melde( [ 'Berti', 'Rainer' ].includes( await p.inputValue( '#h-name' ) ), `${ s }: Ein Name im großen Bild antippen` );
	melde( await p.evaluate( () => location.hash ) === '' && raus.every( ( u ) => /gesichter\.webp|zeichen\.svg$/.test( u ) ), `${ s }: Kein Name verlässt den Browser (${ [ ...new Set( raus ) ].map( ( u ) => u.split( '/' ).pop() ).join() || 'keine Anfrage' })` );
	await p.click( '[data-bild]' );
	melde( await p.locator( 'dialog[open] img' ).first().waitFor( { timeout: 8000 } ).then( () => true, () => false ), `${ s }: Bild zum Teilen` );
	await p.goto( 'about:blank' );
	await p.goto( `${ BASIS }${ s }#J%C3%B6rg` );
	melde( await p.inputValue( '#h-name' ) === 'Jörg' && /Du heißt wie/.test( ( await lies() )?.titel ), `${ s }: Ein geteilter Link trägt den Namen ein` );
	melde( await p.evaluate( () => Object.keys( localStorage ).length + Object.keys( sessionStorage ).length ) === 0, `${ s }: Im Browser bleibt nichts gespeichert` );
	await p.close();
}
// Gladbachs Orte: Der gelesene Ort leuchtet auf der Karte, die Namen springen zu ihrem Ort, am Handy geht es zurück zur Karte.
// Wäre, wäre, Fahrradkette: Jede Regel und jede Saison sortiert die Tabelle richtig, die Striche enden bei ihrem Verein, der Link führt zurück.
for ( const s of liste( 'REGELN' ) ) {
	const p = await seite( { viewport: { width: 390, height: 844 } } );
	await p.goto( BASIS + s, { waitUntil: 'load' } );
	const stand = () => p.evaluate( () => {
		const d = JSON.parse( document.querySelector( '[data-regeln] script' ).textContent ), q = ( x ) => [ ...document.querySelectorAll( x ) ], namen = ( x ) => q( `${ x } b` ).map( ( b ) => b.textContent ), a = namen( '.regel__damals' ), b = namen( '.regel__neu' );
		const werte = q( '.regel__neu li span' ).map( ( e ) => +e.textContent ), regel = document.querySelector( '[data-regel][aria-pressed="true"]' ).dataset.regel, n = a.length;
		// Die Striche stehen in der Reihenfolge von damals, nur Gladbach kommt zuletzt.
		const wer = [ ...a.filter( ( x ) => x !== 'Gladbach' ), 'Gladbach' ], wege = q( '.regel__tafel path' ).map( ( w ) => w.getAttribute( 'd' ) );
		return { jahr: document.querySelector( '.regel__wann b' ).textContent, regel, titel: document.querySelector( '#w-stand' ).textContent, n, gleich: [ ...a ].sort().join() === [ ...b ].sort().join(), sortiert: werte.every( ( w, i ) => ! i || ( regel === 'gegen' ? w >= werte[ i - 1 ] : w <= werte[ i - 1 ] ) ),
			wege: wege.length === n && wege.every( ( w, i ) => w === `M0 ${ a.indexOf( wer[ i ] ) + .5 }L100 ${ b.indexOf( wer[ i ] ) + .5 }` ), platz: b.indexOf( 'Gladbach' ) + 1, hier: q( '.regel__saeulen i' ).findIndex( ( i ) => 'hier' in i.dataset ), regler: +document.querySelector( '.regel__zeit input' ).value, saison: Object.keys( d.jahre ).length, quer: document.documentElement.scrollWidth - innerWidth, hash: location.hash };
	} );
	const gut = ( o ) => o.gleich && o.sortiert && o.wege && o.quer <= 0;
	const anfang = await stand();
	melde( gut( anfang ) && anfang.jahr === '2008/09' && anfang.regel === 'zwei' && anfang.platz === 16 && ! anfang.hash, `${ s }: Zu Beginn steht 2008/09 mit zwei Punkten da (${ JSON.stringify( anfang ) })` );
	const daneben = [];
	for ( const r of [ 'drei', 'zwei', 'quot', 'siege', 'tore', 'gegen' ] ) {
		await p.click( `[data-regel="${ r }"]` );
		await p.waitForTimeout( 620 );
		const o = await stand();
		if ( ! gut( o ) || o.regel !== r || o.hash !== `#2008-09&regel=${ r }` ) daneben.push( JSON.stringify( o ) );
	}
	melde( ! daneben.length, `${ s }: Jede Regel sortiert die Tabelle neu (${ daneben.join( ' ' ) || 6 })` );
	daneben.length = 0;
	const jahre = anfang.saison;
	for ( let i = 0; i < jahre; i++ ) {
		const o = await p.evaluate( ( x ) => { const f = document.querySelector( '.regel__zeit input' ); f.value = +f.min + x; f.dispatchEvent( new Event( 'input', { bubbles: true } ) ); }, i ).then( stand );
		if ( ! gut( o ) || o.hier !== i || o.regler !== 1965 + i ) daneben.push( JSON.stringify( o ) );
	}
	melde( jahre >= 61 && ! daneben.length, `${ s }: Der Regler zeigt jede Saison (${ daneben.slice( 0, 2 ).join( ' ' ) || jahre })` );
	await p.click( '[data-weiter="1"]', { force: true } );
	melde( ( await stand() ).hier === jahre - 1 && await p.getAttribute( '[data-weiter="1"]', 'aria-disabled' ) === 'true', `${ s }: Nach der letzten Saison geht es nicht weiter` );
	await p.click( '[data-weiter="-1"]' );
	melde( ( await stand() ).hier === jahre - 2, `${ s }: Ein Schritt zurück` );
	const feld = await p.locator( '.regel__saeulen' ).evaluate( ( e ) => e.offsetWidth );
	await p.click( '.regel__saeulen', { position: { x: feld * ( 8.5 / jahre ), y: 30 } } );
	melde( ( await stand() ).jahr === '1973/74', `${ s }: Ein Tipp auf die Säulen wählt die Saison (${ ( await stand() ).jahr })` );
	await p.click( '[data-zeig="1983 drei"]' );
	await p.waitForTimeout( 900 );
	const fall = await stand();
	melde( fall.jahr === '1983/84' && fall.regel === 'drei' && fall.platz === 2 && await p.evaluate( () => { const r = document.querySelector( '.regel__buehne' ).getBoundingClientRect(); return r.top > -5 && r.top < innerHeight / 2; } ), `${ s }: Eine Geschichte zeigt ihre Tabelle (${ JSON.stringify( fall ) })` );
	await p.goto( 'about:blank' );
	await p.goto( BASIS + s + '#1976-77&regel=tore', { waitUntil: 'load' } );
	const direkt = await stand();
	melde( direkt.jahr === '1976/77' && direkt.regel === 'tore' && direkt.platz === 8 && gut( direkt ), `${ s }: Ein Link führt zu seiner Tabelle (${ direkt.jahr } ${ direkt.regel } ${ direkt.platz })` );
	melde( await p.evaluate( () => Object.keys( localStorage ).length + Object.keys( sessionStorage ).length ) === 0, `${ s }: Im Browser bleibt nichts gespeichert` );
	await p.close();
	const ohne = await seite( { viewport: { width: 390, height: 844 }, javaScriptEnabled: false } );
	await ohne.goto( BASIS + s, { waitUntil: 'load' } );
	melde( await ohne.locator( '.regel__neu li >> visible=true' ).count() === 18 && await ohne.locator( '.regel .mit-js >> visible=true' ).count() === 0, `${ s }: Ohne Skript steht 2008/09 da` );
	await ohne.close();
}
// Am Wetter lag es nicht: Jedes Grad sagt dasselbe wie die Tabelle, Regler, Tasten, Tippen ins Bild und der Link führen zum selben Stand.
for ( const s of liste( 'WETTER' ) ) {
	const glatt = ( t ) => t.replace( /\u2060/g, '' ).replace( /[\s\u00a0]+/g, ' ' ).trim();
	const ohne = await seite( { viewport: { width: 390, height: 844 }, javaScriptEnabled: false } );
	await ohne.goto( BASIS + s, { waitUntil: 'load' } );
	const roh = glatt( await ohne.textContent( '.wetter__stand' ) ), zu = await ohne.locator( '.wetter .mit-js >> visible=true' ).count();
	await ohne.close();
	const p = await seite( { viewport: { width: 390, height: 844 } } );
	await p.goto( BASIS + s, { waitUntil: 'load' } );
	melde( ! zu && roh.length > 100 && glatt( await p.textContent( '.wetter__stand' ) ) === roh, `${ s }: Skript und Server schreiben denselben Stand (${ roh })` );
	const tafel = await p.$$eval( '.wetter__tafel tbody tr', ( l ) => l.map( ( z ) => [ ...z.children ].map( ( e ) => parseInt( e.textContent.replace( /\u2060/g, '' ).replace( '−', '-' ), 10 ) ) ) );
	const WORT = { ein: 1, eine: 1, zwei: 2, drei: 3, vier: 4, fünf: 5, sechs: 6, sieben: 7, acht: 8, neun: 9, zehn: 10, elf: 11, zwölf: 12, beide: 2 };
	const stand = () => p.evaluate( () => { const t = ( x ) => document.querySelector( `[data-zeigt="${ x }"]` ); return { g: t( 'g' ).textContent, s: t( 's' ).textContent, p: t( 'p' ).textContent, gut: t( 3 ).hidden ? '' : t( 3 ).textContent, schlimm: t( 4 ).hidden ? '' : t( 4 ).textContent, wege: [ ...document.querySelectorAll( '.wetter__stand a' ) ].every( ( a ) => a.pathname.startsWith( '/saison/' ) ), wert: +document.querySelector( '.wetter input' ).value, sagt: document.querySelector( '.wetter input' ).getAttribute( 'aria-valuetext' ), quer: document.documentElement.scrollWidth - innerWidth }; } );
	const falsch = [];
	for ( const [ g, n, sieg, remis, aus ] of tafel ) {
		await p.evaluate( ( w ) => { const e = document.querySelector( '.wetter input' ); e.value = w; e.dispatchEvent( new Event( 'input', { bubbles: true } ) ); }, g );
		const x = await stand(), satz = glatt( x.s );
		const zahl = ( wort ) => { const m = satz.match( new RegExp( `(\\S+) ${ wort }` ) ); return m ? WORT[ m[ 1 ] ] ?? +m[ 1 ] : 0; };
		const allein = /und (beide Male|jedes Mal|beide Spiele endeten|alle Spiele endeten) (gewonnen|unentschieden|verloren)/.exec( satz );
		const paar = n === 1 ? `${ x.gut }${ x.schlimm }`.startsWith( 'Dieses Spiel war es' ) : ( n && remis === n ? x.gut.startsWith( 'Das eine Spiel' ) && x.schlimm.startsWith( 'Das andere Spiel' ) : ( sieg > 0 ) === x.gut.startsWith( 'Am schönsten' ) && ( aus > 0 ) === x.schlimm.startsWith( 'Am schlimmsten' ) );
		const ist = allein ? [ 'gewonnen', 'unentschieden', 'verloren' ].map( ( w ) => w === allein[ 2 ] ? n : 0 ) : [ zahl( 'Siege?' ), zahl( 'Remis' ), zahl( 'Niederlagen?' ) ];
		if ( x.wert !== g || ist.join() !== [ sieg, remis, aus ].join() || sieg + remis + aus !== n || ! x.wege || x.quer > 0 || ! x.g.startsWith( `${ g < 0 ? '−' : '' }${ Math.abs( g ) }°` ) || ! paar || ( n >= 10 ) !== glatt( x.p ).startsWith( `Das sind ${ Math.round( 100 * sieg / n ) } Prozent Siege, über alle Spiele sind es ` ) ) falsch.push( JSON.stringify( [ g, n, sieg, remis, aus, x ] ) );
	}
	melde( tafel.length > 40 && ! falsch.length, `${ s }: Jedes Grad sagt dasselbe wie die Tabelle (${ falsch.slice( 0, 2 ).join( ' ' ) || tafel.length })` );
	const letztes = tafel[ tafel.length - 1 ][ 0 ];
	melde( await p.getAttribute( '[data-schritt="1"]', 'aria-disabled' ) === 'true' && ( await stand() ).wert === letztes, `${ s }: Am Ende ist die Taste aus` );
	await p.click( '[data-schritt="-1"]' );
	await p.waitForTimeout( 500 );
	melde( ( await stand() ).wert === letztes - 1 && await p.evaluate( () => location.hash ) === `#grad-${ letztes - 1 }` && ( await p.textContent( '.wetter__status' ) ).includes( `Bei ${ letztes - 1 } Grad` ), `${ s }: Ein Grad kälter, mit Adresse und Ansage` );
	const feld = await p.locator( '.wetter__saeulen' ).boundingBox();
	await p.click( '.wetter__saeulen', { position: { x: feld.width * 1.5 / tafel.length, y: 60 } } );
	await p.waitForTimeout( 500 );
	melde( ( await stand() ).wert === tafel[ 1 ][ 0 ] && await p.evaluate( () => location.hash ) === `#grad-minus-${ -tafel[ 1 ][ 0 ] }`, `${ s }: Tippen ins Bild wählt das Grad darunter` );
	const mitten = await p.evaluate( () => { const m = ( e ) => { const r = e.getBoundingClientRect(); return r.left + r.width / 2; }, i = document.querySelector( '.wetter input' ), r = i.getBoundingClientRect(), k = 32; return Math.abs( m( document.querySelector( '.wetter__marke' ) ) - ( r.left + k / 2 + ( r.width - k ) * ( i.value - i.min ) / ( i.max - i.min ) ) ); } );
	melde( mitten < 1.5, `${ s }: Der Knopf steht genau unter der Säule (${ mitten.toFixed( 2 ) })` );
	await p.click( '[data-bild]' );
	await p.waitForSelector( 'dialog[open] img', { timeout: 8000 } );
	melde( await p.evaluate( () => document.querySelector( 'dialog[open] img' ).naturalHeight === 1350 ), `${ s }: Als Bild` );
	for ( const [ raute, soll ] of [ [ '#grad-12', 12 ], [ '#grad-minus-3', -3 ], [ '#grad-99', 4 ], [ '#grad-minus-x', 4 ] ] ) {
		await p.goto( 'about:blank' );
		await p.goto( BASIS + s + raute, { waitUntil: 'load' } );
		melde( ( await stand() ).wert === soll, `${ s }${ raute }: Der Link führt zu ${ soll } Grad` );
	}
	const oben = await p.evaluate( () => document.querySelector( '.wetter__rohr' ).getBoundingClientRect().top );
	await p.goto( 'about:blank' );
	await p.goto( BASIS + s + '#grad-30', { waitUntil: 'load' } );
	const da = await p.evaluate( () => [ scrollY, document.querySelector( '.wetter__saeulen' ).getBoundingClientRect().top, innerHeight ] );
	melde( oben > 300 && da[ 0 ] > 300 && da[ 1 ] > 0 && da[ 1 ] < da[ 2 ] - 200, `${ s }#grad-30: Der Link landet beim Thermometer (${ da.map( Math.round ) })` );
	melde( await p.evaluate( () => ! localStorage.length && ! sessionStorage.length ), `${ s }: Gespeichert wird nichts` );
	await p.close();
}
// Wer trug die 10? Zu jeder Nummer passen Satz, Liste und Trikot zusammen. Der eigene Name steht nur auf dem Trikot, nie in Adresse, Ansage oder Speicher.
for ( const s of liste( 'NUMMERN' ) ) {
	const glatt = ( t ) => t.replace( /\u2060/g, '' ).replace( /[\s\u00a0]+/g, ' ' ).trim();
	const stand = ( x ) => x.evaluate( () => ( { satz: document.querySelector( '[data-zeigt="s"]' ).textContent, name: document.querySelector( '.rn__name' ).textContent, zahl: document.querySelector( '.rn__zahl' ).textContent, zeilen: [ ...document.querySelectorAll( '[data-zeigt="l"] li' ) ].map( ( l ) => `${ l.textContent } ${ l.querySelector( 'a' )?.pathname }` ).join( ' | ' ) } ) );
	const ohne = await seite( { viewport: { width: 390, height: 844 }, javaScriptEnabled: false } );
	await ohne.goto( BASIS + s, { waitUntil: 'load' } );
	const roh = await stand( ohne ), zu = await ohne.locator( '.rn .mit-js >> visible=true' ).count();
	await ohne.close();
	const p = await seite( { viewport: { width: 390, height: 844 } } ), anfragen = [];
	await p.goto( BASIS + s, { waitUntil: 'load' } );
	const mit = await stand( p );
	melde( ! zu && mit.zahl === '10' && glatt( JSON.stringify( mit ) ) === glatt( JSON.stringify( roh ) ), `${ s }: Skript und Server schreiben dasselbe (${ glatt( roh.satz ) })` );
	const lauf = await p.evaluate( () => {
		const WORT = { Nur: 1, Zwei: 2, Drei: 3, Vier: 4, Fünf: 5, Sechs: 6, Sieben: 7, Acht: 8, Neun: 9, Zehn: 10, Elf: 11, Zwölf: 12 }, WORTE = [ '', 'ein', 'zwei', 'drei', 'vier', 'fünf', 'sechs', 'sieben', 'acht', 'neun', 'zehn', 'elf', 'zwölf' ], falsch = [], wege = new Set();
		for ( const r of document.querySelectorAll( '[name="rn"]' ) ) {
			r.click();
			const satz = document.querySelector( '[data-zeigt="s"]' ).textContent, l = [ ...document.querySelectorAll( '[data-zeigt="l"] li' ) ], n = WORT[ satz.split( ' ' )[ 0 ] ] ?? +satz.split( ' ' )[ 0 ];
			const tore = l.reduce( ( t, z ) => t + ( parseInt( z.querySelector( '.rn__tore' )?.textContent, 10 ) || 0 ), 0 ), wort = satz.match( /(\S+) Tore?\./ )?.[ 1 ] ?? '', soll = WORTE.indexOf( wort ) > 0 ? WORTE.indexOf( wort ) : +wort;
			l.forEach( ( z ) => { const a = z.querySelector( 'a' ); if ( a ) wege.add( a.pathname ); } );
			if ( n !== l.length || tore !== soll || document.querySelector( '.rn__zahl' ).textContent !== r.value || ! satz.includes( ` die ${ r.value }. ` ) || document.querySelector( '[data-mehr]' ).hidden !== l.length < 9 ) falsch.push( `${ r.value } ${ satz } ${ l.length } ${ tore }` );
		}
		return { n: document.querySelectorAll( '[name="rn"]' ).length, falsch: falsch.slice( 0, 3 ), wege: [ ...wege ] };
	} );
	melde( lauf.n > 40 && ! lauf.falsch.length, `${ s }: Alle ${ lauf.n } Nummern stimmen ${ lauf.falsch.join( ' | ' ) }` );
	const tot = [];
	for ( const w of lauf.wege.filter( ( x, i, l ) => i % Math.ceil( l.length / 12 ) === 0 ) ) { const r = await p.request.get( BASIS + w ); if ( r.status() !== 200 ) tot.push( `${ w } ${ r.status() }` ); }
	melde( lauf.wege.length > 200 && ! tot.length, `${ s }: Die Seiten der ${ lauf.wege.length } Spieler gibt es ${ tot.join( ' ' ) }` );
	await p.click( '.rn__wahl label:has-text("24")' );
	await p.waitForTimeout( 600 );
	melde( await p.evaluate( () => location.hash === '#24' && document.querySelector( '.rn__status' ).textContent === document.querySelector( '[data-zeigt="s"]' ).textContent ), `${ s }: Tippen auf die 24 steht in der Adresse und wird angesagt` );
	p.on( 'request', ( r ) => anfragen.push( r.url() ) );
	await p.fill( '#rn-name', 'Quappe' );
	await p.keyboard.press( 'Enter' );
	const eigen = await stand( p );
	await p.click( '.rn__wahl label:has-text("33")' );
	await p.waitForTimeout( 600 );
	const danach = await stand( p );
	await p.click( '.rn [data-bild]' );
	await p.waitForSelector( 'dialog[open] img', { timeout: 8000 } );
	const bild = await p.evaluate( () => ( { hoch: document.querySelector( 'dialog[open] img' ).naturalHeight, text: document.querySelector( 'dialog[open]' ).innerHTML } ) );
	await p.keyboard.press( 'Escape' );
	const spuren = await p.evaluate( () => `${ location.href } ${ document.title } ${ document.querySelector( '.rn__status' ).textContent } ${ document.cookie } ${ JSON.stringify( { ...localStorage, ...sessionStorage } ) }` );
	melde( eigen.name === 'QUAPPE' && eigen.zahl === '24' && danach.name === 'QUAPPE' && danach.zahl === '33' && bild.hoch === 1350 && ! /quappe/i.test( spuren + bild.text + anfragen.join() ), `${ s }: Der eigene Name steht nur auf dem Trikot` );
	await p.fill( '#rn-name', '' );
	melde( ( await stand( p ) ).name !== 'QUAPPE', `${ s }: Ohne eigenen Namen steht wieder der Spieler da` );
	await p.click( '.rn__tafel li:nth-child(2) a' );
	await p.waitForTimeout( 600 );
	melde( await p.evaluate( () => location.hash === document.querySelector( '.rn__tafel li:nth-child(2) a' ).hash && Math.abs( document.querySelector( '.rn__kopf' ).getBoundingClientRect().top ) < 120 ), `${ s }: Eine Nummer aus der Tafel führt nach oben zum Trikot` );
	for ( const [ raute, soll ] of [ [ '#7', '7' ], [ '#0', '10' ], [ '#99', '10' ], [ '#quatsch', '10' ] ] ) {
		await p.goto( 'about:blank' );
		await p.goto( BASIS + s + raute, { waitUntil: 'load' } );
		melde( ( await stand( p ) ).zahl === soll, `${ s }${ raute }: zeigt die ${ soll }` );
	}
	melde( await p.evaluate( () => ! localStorage.length && ! sessionStorage.length ), `${ s }: Gespeichert wird nichts` );
	await p.close();
}
// Auf dem Papier: In jedem der 324 Felder passen Satz und Liste zusammen. Auswahl, Tippen ins Bild, Beispiele und Link führen zum selben Feld.
for ( const s of liste( 'PAPIER' ) ) {
	const glatt = ( t ) => t.replace( /\u2060/g, '' ).replace( /[\s\u00a0]+/g, ' ' ).trim();
	const stand = ( x ) => x.evaluate( () => ( { satz: document.querySelector( '[data-zeigt="s"]' ).textContent, zeilen: [ ...document.querySelectorAll( '[data-zeigt="l"] li' ) ].map( ( l ) => `${ l.className } ${ l.textContent } ${ l.querySelector( 'a' )?.pathname }` ).join( ' | ' ) } ) );
	const ohne = await seite( { viewport: { width: 390, height: 844 }, javaScriptEnabled: false } );
	await ohne.goto( BASIS + s, { waitUntil: 'load' } );
	const roh = await stand( ohne ), zu = await ohne.locator( '.papier .mit-js >> visible=true' ).count(), alle = +glatt( await ohne.textContent( '.papier .titelkopf__satz' ) ).match( /([\d.]+) Bundesligaspiele/ )[ 1 ].replace( '.', '' );
	await ohne.close();
	const p = await seite( { viewport: { width: 390, height: 844 } } );
	await p.goto( BASIS + s, { waitUntil: 'load' } );
	const mit = await stand( p );
	melde( ! zu && glatt( mit.satz ) === glatt( roh.satz ) && glatt( mit.zeilen ) === glatt( roh.zeilen ), `${ s }: Skript und Server schreiben dasselbe (${ glatt( roh.satz ) })` );
	const lauf = await p.evaluate( () => {
		const WORT = { ein: 1, eine: 1, einmal: 1, zwei: 2, drei: 3, vier: 4, fünf: 5, sechs: 6, sieben: 7, acht: 8, neun: 9, zehn: 10, elf: 11, zwölf: 12 }, zahl = ( t, muster ) => { const m = t.match( muster ); return m ? WORT[ m[ 1 ] ] ?? parseInt( m[ 1 ], 10 ) : 0; };
		const wir = document.querySelector( '[data-platz="wir"]' ), die = document.querySelector( '[data-platz="die"]' ), falsch = [], wege = [];
		let n = 0;
		for ( let w = 1; w < 19; w++ ) for ( let g = 1; g < 19; g++ ) {
			wir.value = w; wir.dispatchEvent( new Event( 'change', { bubbles: true } ) );
			die.value = g; die.dispatchEvent( new Event( 'change', { bubbles: true } ) );
			const mehr = document.querySelector( '[data-mehr]' ); if ( ! mehr.hidden ) mehr.click();
			const satz = document.querySelector( '[data-zeigt="s"]' ).textContent, l = [ ...document.querySelectorAll( '[data-zeigt="l"] li' ) ], f = document.querySelector( '.papier__feld' ).style;
			const ist = [ 's', 'u', 'n' ].map( ( k ) => l.filter( ( z ) => z.className === `ist-${ k }` ).length ), soll = [ zahl( satz, /(\S+) Siege?/ ), zahl( satz, /(\S+) Remis/ ), zahl( satz, /(\S+) Niederlagen?/ ) ], mal = satz.includes( 'einmal' ) ? 1 : zahl( satz, /spielte Gladbach (\S+?)-?mal/ );
			n += l.length;
			wege.push( ...l.map( ( z ) => z.querySelector( 'a' )?.pathname ) );
			if ( ist.join() !== soll.join() || mal !== l.length || +f.getPropertyValue( '--x' ) !== g || +f.getPropertyValue( '--y' ) !== w || l.some( ( z ) => { const [ a, b ] = z.textContent.split( ' ' )[ 0 ].split( ':' ).map( Number ); return z.className !== `ist-${ a > b ? 's' : a < b ? 'n' : 'u' }`; } ) ) falsch.push( `${ w }-${ g } ${ satz } ${ l.length }` );
		}
		return { n, falsch: falsch.slice( 0, 3 ), wege };
	} );
	melde( lauf.n === alle && ! lauf.falsch.length, `${ s }: Alle 324 Felder stimmen, zusammen ${ lauf.n } von ${ alle } Spielen ${ lauf.falsch.join( ' | ' ) }` );
	const probe = lauf.wege.filter( Boolean ).filter( ( w, i, l ) => i % Math.ceil( l.length / 12 ) === 0 ), tot = [];
	for ( const w of probe ) { const r = await p.request.get( BASIS + w, { maxRedirects: 0 } ); if ( r.status() !== 200 ) tot.push( `${ w } ${ r.status() }` ); }
	melde( probe.length > 5 && ! tot.length, `${ s }: Die Spielberichte gibt es (${ tot.join( ' ' ) || probe.length })` );
	const k = ( await p.locator( '.papier__feld' ).boundingBox() ).width / 19, wo = () => p.evaluate( () => [ location.hash, document.querySelector( '[data-platz="wir"]' ).value, document.querySelector( '[data-platz="die"]' ).value ].join( ' ' ) );
	await p.click( '.papier__feld', { position: { x: 1.5 * k, y: 18.5 * k } } );
	await p.waitForTimeout( 600 );
	melde( await wo() === '#18-1 18 1' && /Achtzehnter .*gegen den Ersten/.test( glatt( await p.textContent( '.papier__status' ) ) ), `${ s }: Tippen ins Bild wählt das Feld und sagt es an (${ await wo() })` );
	await p.click( '.papier__proben a' );
	await p.waitForTimeout( 300 );
	const ziel = await p.getAttribute( '.papier__proben a', 'href' );
	melde( await wo() === `${ ziel } ${ ziel.slice( 1 ).replace( '-', ' ' ) }` && ( await p.textContent( '.papier__status' ) ).length > 20, `${ s }: Das Beispiel führt zu ${ await wo() }` );
	await p.click( '[data-bild]' );
	await p.waitForSelector( 'dialog[open] img', { timeout: 8000 } );
	melde( await p.evaluate( () => document.querySelector( 'dialog[open] img' ).naturalHeight === 1350 ), `${ s }: Als Bild` );
	const anfang = mit.satz;
	for ( const [ raute, soll ] of [ [ '#7-3', /^Als Siebter .*den Dritten/ ], [ '#9-9', /Neunter .*den Neunten/ ], [ '#19-1', null ], [ '#0-4', null ], [ '#quatsch', null ] ] ) {
		await p.goto( 'about:blank' );
		await p.goto( BASIS + s + raute, { waitUntil: 'load' } );
		const satz = ( await stand( p ) ).satz;
		melde( soll ? soll.test( satz ) : satz === anfang, `${ s }${ raute }: ${ satz }` );
	}
	melde( await p.evaluate( () => ! localStorage.length && ! sessionStorage.length ), `${ s }: Gespeichert wird nichts` );
	await p.close();
}
// Ihr schon wieder: Skript und Server schreiben jede Zeile gleich, die Suche findet jeden, und was jemand eintippt, verlässt das Feld nicht.
for ( const s of liste( 'STRICHE' ) ) {
	const glatt = ( t ) => t.replace( /\u2060/g, '' ).replace( /[\s\u00a0]+/g, ' ' ).trim();
	const ohne = await seite( { viewport: { width: 390, height: 844 }, javaScriptEnabled: false } );
	await ohne.goto( BASIS + s, { waitUntil: 'load' } );
	const lies = ( x ) => x.evaluate( () => [ ...document.querySelectorAll( '[data-liste] .striche__mann' ) ].map( ( e ) => ( { name: e.dataset.name, id: e.id, kopf: e.querySelector( 'summary' ).textContent, innen: [ ...( e.querySelector( 'summary + div' )?.children ?? [] ) ].filter( ( k ) => ! k.matches( '.mit-js' ) ).map( ( k ) => k.textContent ).join( ' ' ), wege: [ ...e.querySelectorAll( 'a' ) ].map( ( a ) => a.pathname ).join( ' ' ), striche: [ ...e.querySelectorAll( 'summary path' ) ].map( ( w ) => `${ w.getAttribute( 'class' ) } ${ w.getAttribute( 'd' ) }` ).join( ' ' ) } ) ) );
	const roh = await lies( ohne ), zu = await ohne.locator( '.striche .mit-js >> visible=true' ).count();
	await ohne.close();
	melde( roh.length > 30 && ! zu, `${ s }: Ohne Skript stehen die besten ${ roh.length } da` );
	const p = await seite( { viewport: { width: 390, height: 844 } } );
	await p.goto( BASIS + s, { waitUntil: 'load' } );
	const stand = async ( frage ) => { await p.fill( '#g-name', frage ); await p.waitForTimeout( 450 ); return { da: await lies( p ), text: glatt( await p.textContent( '.striche__status' ) ), hash: await p.evaluate( () => location.hash ) }; };
	const falsch = [];
	for ( const r of roh ) {
		await p.fill( '#g-name', r.name );
		await p.evaluate( ( n ) => { const e = document.getElementById( n ); e.open = false; e.open = true; }, r.id );
		await p.waitForFunction( ( n ) => document.getElementById( n )?.querySelector( 'summary + div' ), r.id );
		const x = ( await lies( p ) ).find( ( e ) => e.name === r.name );
		if ( ! x || [ 'id', 'kopf', 'innen', 'wege', 'striche' ].some( ( k ) => glatt( x[ k ] ) !== glatt( r[ k ] ) ) ) falsch.push( JSON.stringify( [ r, x ] ) );
	}
	melde( ! falsch.length, `${ s }: Skript und Server schreiben jede Zeile gleich (${ falsch.length } ${ ( falsch[ 0 ] ?? '' ).slice( 0, 900 ) })` );
	// Jeder Verein: Die Zahlen noch einmal aus den Daten der Seite gerechnet.
	await p.fill( '#g-name', '' );
	const daten = await p.evaluate( () => JSON.parse( document.querySelector( '[data-striche] script' ).textContent ) );
	const vereine = await p.$$eval( '#g-verein option', ( l ) => l.slice( 1 ).map( ( e ) => [ e.value, e.textContent ] ) ), daneben = [];
	// Safari nimmt nur hundert Adressen in zehn Sekunden an, deshalb dort jeder dritte.
	for ( const [ wert, roher ] of vereine.filter( ( _, i ) => art !== 'webkit' || i % 3 === 0 ) ) {
		const name = glatt( roher );
		const soll = daten.leute.map( ( [ , x ] ) => x.filter( ( _, i ) => i % 3 === 0 ).filter( ( n ) => daten.vereine[ daten.spiele[ n ][ 1 ] ][ 3 ] === name ).length ).filter( Boolean ).sort( ( a, b ) => b - a );
		await p.evaluate( ( w ) => { const e = document.querySelector( '#g-verein' ); e.value = w; e.dispatchEvent( new Event( 'change', { bubbles: true } ) ); }, wert );
		const ist = await p.evaluate( () => [ [ ...document.querySelectorAll( '[data-liste] .striche__mann summary > b' ) ].map( ( e ) => parseInt( e.textContent, 10 ) ), document.querySelector( '[data-alle]' )?.textContent ?? '', location.hash ] );
		if ( ! soll.length || ist[ 0 ].join() !== soll.slice( 0, 20 ).join() || ( soll.length > 20 ) !== ist[ 1 ].includes( String( soll.length ) ) || ist[ 2 ] !== `#verein-${ wert }` ) daneben.push( JSON.stringify( [ name, soll, ist ] ) );
	}
	melde( vereine.length > 100 && ! daneben.length, `${ s }: Jeder Verein lässt sich wählen (${ daneben.slice( 0, 2 ).join( ' ' ).slice( 0, 400 ) || vereine.length })` );
	await p.selectOption( '#g-verein', { label: 'Köln' } );
	const koeln = await stand( '' );
	const alle = +koeln.text.match( /(\d+) Spieler/ )[ 1 ];
	await p.click( '[data-alle]' );
	melde( await p.locator( '[data-liste] .striche__mann' ).count() === alle && await p.evaluate( () => document.activeElement.parentElement === document.querySelectorAll( '[data-liste] .striche__mann' )[ 20 ] ), `${ s }: „Alle zeigen“ zeigt alle ${ alle } Kölner und bleibt an der Stelle` );
	await p.selectOption( '#g-verein', '' );
	const [ ue, u, nur, keiner, leer ] = [ await stand( 'müller' ), await stand( 'Muller' ), await stand( 'mueller' ), await stand( 'qqqq' ), await stand( '' ) ];
	const namen = ( x ) => x.da.map( ( e ) => e.name ).join();
	melde( ue.da.length > 8 && namen( ue ) === namen( u ) && namen( ue ) === namen( nur ) && ue.da[ 0 ].name === 'Gerd Müller' && /^\d+ Spieler gefunden, zusammen \d+ Tore\.$/.test( ue.text ), `${ s }: „müller“, „Muller“ und „mueller“ finden dieselben (${ ue.text })` );
	melde( ! keiner.da.length && keiner.text.includes( 'finden wir keinen Torschützen' ) && namen( leer ) === roh.map( ( e ) => e.name ).join() && ! leer.text, `${ s }: Unbekannter Name, danach wieder die ganze Liste (${ keiner.text })` );
	const [ stan, um, mitte ] = [ await stand( 'Reinhard Libuda' ), await stand( 'kirsten ulf' ), await stand( 'Max Kirsten' ) ];
	melde( stan.da[ 0 ]?.name === 'Stan Libuda' && stan.text === 'So finden wir niemanden, aber einen Spieler mit demselben Nachnamen.' && namen( um ) === 'Ulf Kirsten' && namen( mitte ) === 'Ulf Kirsten', `${ s }: Ein anderer Vorname führt über den Nachnamen zum Spieler, die Reihenfolge ist egal (${ stan.text } ${ namen( um ) } ${ namen( mitte ) })` );
	await p.fill( '#g-name', '' );
	await p.selectOption( '#g-verein', { label: 'Düsseldorf' } );
	const allofs = ( await stand( 'allofs klaus' ) ).da[ 0 ];
	melde( allofs.kopf.startsWith( '6 Tore' ) && glatt( allofs.kopf ).includes( 'insgesamt 15 Tore' ), `${ s }: Bei einem Verein steht dabei, wie viele es insgesamt sind (${ glatt( allofs?.kopf ?? '' ) })` );
	await p.selectOption( '#g-verein', '' );
	await stand( '' );
	melde( [ ue, u, nur, keiner ].every( ( x ) => ! x.hash ) && await p.evaluate( () => ! localStorage.length && ! sessionStorage.length ), `${ s }: Was jemand eintippt, steht weder in der Adresse noch im Speicher` );
	await p.click( '#klaus-allofs summary' );
	await p.waitForTimeout( 200 );
	const offen = await p.evaluate( () => location.hash );
	await p.click( '#klaus-allofs [data-bild]' );
	await p.waitForSelector( 'dialog[open] img', { timeout: 8000 } );
	melde( offen === '#klaus-allofs' && await p.evaluate( () => document.querySelector( 'dialog[open] img' ).naturalHeight === 1350 ), `${ s }: Als Bild (${ offen })` );
	for ( const [ raute, name, text ] of [ [ 'marco-reus', 'Marco Reus', 'alle neun verloren' ], [ 'heung-min-son', 'Heung-min Son', 'Minute' ], [ 'guenter-netzer', '', '' ], [ 'verein-union-berlin', 'Danilho Doekhi', '' ] ] ) {
		await p.goto( 'about:blank' );
		await p.goto( `${ BASIS }${ s }#${ raute }`, { waitUntil: 'load' } );
		await p.waitForTimeout( 900 );
		const x = await p.evaluate( ( n ) => { const e = [ ...document.querySelectorAll( '[data-liste] .striche__mann' ) ].find( ( m ) => m.dataset.name === n ), r = e?.getBoundingClientRect(); return { offen: e?.open, text: e?.textContent ?? '', oben: r?.top, hoch: innerHeight, y: scrollY, quer: document.documentElement.scrollWidth - innerWidth }; }, name );
		melde( x.quer <= 0 && ( name ? x.oben > 0 && x.oben < x.hoch && ( ! text || ( x.offen && glatt( x.text ).includes( text ) ) ) : x.y === 0 ), `${ s }#${ raute }: Der Link führt zur richtigen Zeile (${ JSON.stringify( { ...x, text: x.text.length } ) })` );
	}
	await p.close();
}
// Das hatten wir schon mal: Jedes Paar rechnet auf der Seite dasselbe wie der Server, Regler, Auswahl, Liste und Link führen zum richtigen Stand.
for ( const s of liste( 'ZWILLING' ) ) {
	const p = await seite( { viewport: { width: 390, height: 844 } } );
	await p.goto( BASIS + s, { waitUntil: 'load' } );
	const glatt = ( t ) => t.replace( /\u2060/g, '' ).replace( /[\s\u00a0]+/g, ' ' ).trim();
	const stand = async () => {
		const o = await p.evaluate( () => {
			const q = ( x ) => [ ...document.querySelectorAll( x ) ], t = ( x ) => q( x ).map( ( e ) => e.textContent ), bild = document.querySelector( '.zwilling__bild' ), sel = q( '.zwilling select' ).map( ( e ) => +e.value );
			const d = JSON.parse( document.querySelector( '[data-zwilling] script' ).textContent ), n = +bild.style.getPropertyValue( '--x' );
			const soll = sel.map( ( j ) => { const z = d.saisons.find( ( x ) => x.j === j ), sp = z.p.map( ( _, i ) => z.s.slice( 4 * i, 4 * i + 4 ) ); return { punkte: sp.slice( 0, n ).reduce( ( a, x ) => a + ( x[ 1 ] > x[ 2 ] ? 3 : +( x[ 1 ] === x[ 2 ] ) ), 0 ), platz: z.p[ n - 1 ], tore: sp.slice( 0, n ).reduce( ( a, x ) => a + x[ 1 ], 0 ), lang: sp.length, letzte: `${ sp[ n - 1 ][ 1 ] }:${ sp[ n - 1 ][ 2 ] }` }; } );
			return { wahl: sel, n, soll, punkte: t( '[data-punkte]' ).map( Number ), platz: t( '[data-platz]' ).map( ( x ) => +x.replace( /\D*(\d+).*/, '$1' ) ), tore: t( '[data-zeile="tore"] b' ).map( Number ), titel: document.querySelector( '#w-vorn' ).textContent, zahlen: document.querySelector( '#w-zahlen' ).textContent, spiele: t( '.zwilling__spiele li' ), links: q( '.zwilling__spiele a' ).map( ( a ) => a.pathname ),
				felder: q( '.zwilling__streifen' ).map( ( e ) => e.children.length ), nah: t( '.zwilling__nah li b' ), nahTitel: document.querySelector( '#w-nah' ).textContent, fazit: document.querySelector( '.zwilling__fazit' ).textContent, schnitt: t( '.zwilling__nah small' ), gedrueckt: q( '.zwilling__nah [aria-pressed="true"]' ).length, regler: [ +document.querySelector( '.zwilling__bild input' ).value, +document.querySelector( '.zwilling__bild input' ).max ], dazu: t( '[data-dazu] td' ), wege: q( '[data-zeit]' ).map( ( a ) => a.pathname ), hash: location.hash, quer: document.documentElement.scrollWidth - innerWidth };
		} );
		for ( const k of [ 'titel', 'zahlen', 'nahTitel', 'fazit' ] ) o[ k ] = glatt( o[ k ] );
		for ( const k of [ 'spiele', 'nah', 'schnitt', 'dazu' ] ) o[ k ] = o[ k ].map( glatt );
		return o;
	};
	const gut = ( o ) => o.quer <= 0 && o.soll.every( ( x, i ) => x.punkte === o.punkte[ i ] && x.platz === o.platz[ i ] && x.tore === o.tore[ i ] && x.lang === o.felder[ i ] && o.spiele[ i ].startsWith( `${ x.letzte } ` ) ) && o.regler[ 0 ] === o.n && o.regler[ 1 ] === Math.min( ...o.felder );
	const anfang = await stand();
	const ohne = await seite( { viewport: { width: 390, height: 844 }, javaScriptEnabled: false } );
	await ohne.goto( BASIS + s, { waitUntil: 'load' } );
	const roh = { titel: glatt( await ohne.textContent( '#w-vorn' ) ), nah: await ohne.$$eval( '.zwilling__nah li b', ( l ) => l.map( ( e ) => e.textContent ) ), fazit: glatt( await ohne.textContent( '.zwilling__fazit' ) ), dazu: ( await ohne.$$eval( '[data-dazu] td', ( l ) => l.map( ( e ) => e.textContent ) ) ).map( glatt ), schnitt: ( await ohne.$$eval( '.zwilling__nah small', ( l ) => l.map( ( e ) => e.textContent ) ) ).map( glatt ), spiele: ( await ohne.$$eval( '.zwilling__spiele li', ( l ) => l.map( ( e ) => e.textContent ) ) ).map( glatt ), zu: await ohne.locator( '.zwilling .mit-js >> visible=true' ).count() };
	await ohne.close();
	melde( gut( anfang ) && ! anfang.hash && anfang.nah.length === 5 && anfang.gedrueckt === 1 && ! roh.zu, `${ s }: Zu Beginn stehen zwei Saisons da (${ JSON.stringify( anfang ).slice( 0, 400 ) })` );
	melde( [ 'titel', 'nah', 'fazit', 'dazu', 'spiele' ].every( ( k ) => JSON.stringify( roh[ k ] ) === JSON.stringify( anfang[ k ] ) ), `${ s }: Ohne Skript steht dasselbe da (${ JSON.stringify( roh ).slice( 0, 300 ) })` );
	// Einmal weg und zurück: Was das Skript neu schreibt, gleicht dem, was der Server geschrieben hat.
	await p.selectOption( '#z-a', '1976' );
	const andere = await stand();
	await p.selectOption( '#z-a', String( anfang.wahl[ 0 ] ) );
	const zurueck = await stand();
	melde( andere.nahTitel.includes( '1976/77' ) && andere.nah.length === 5 && [ 'titel', 'nah', 'fazit', 'dazu', 'spiele', 'nahTitel', 'wege', 'links' ].every( ( k ) => JSON.stringify( zurueck[ k ] ) === JSON.stringify( anfang[ k ] ) ) && JSON.stringify( zurueck.schnitt ) === JSON.stringify( roh.schnitt ), `${ s }: Skript und Server rechnen dasselbe (${ JSON.stringify( [ zurueck.nah, zurueck.schnitt, roh.schnitt, zurueck.fazit, zurueck.wege, anfang.wege ] ) })` );
	const daneben = [], jahre = await p.$$eval( '#z-a option', ( l ) => l.map( ( e ) => e.value ) );
	for ( let i = 0; i < jahre.length; i++ ) {
		await p.evaluate( ( [ a, b ] ) => { for ( const [ k, v ] of [ [ 'a', a ], [ 'b', b ] ] ) { const e = document.querySelector( `#z-${ k }` ); e.value = v; e.dispatchEvent( new Event( 'change', { bubbles: true } ) ); } }, [ jahre[ i ], jahre[ ( i * 7 + 3 ) % jahre.length ] ] );
		const o = await stand();
		if ( ! gut( o ) || o.wahl[ 0 ] === o.wahl[ 1 ] ) daneben.push( JSON.stringify( [ o.wahl, o.n, o.punkte, o.soll ] ) );
	}
	melde( jahre.length >= 62 && ! daneben.length, `${ s }: Jede Saison lässt sich wählen (${ daneben.slice( 0, 2 ).join( ' ' ) || jahre.length })` );
	await p.click( '[data-zeig="2010 1998 17"]' );
	await p.waitForTimeout( 900 );
	const paar = await stand();
	melde( gut( paar ) && paar.titel === 'Nach 17 Spielen stand es gleich' && paar.hash === '#2010-1998-17' && await p.evaluate( () => { const r = document.querySelector( '.zwilling__buehne' ).getBoundingClientRect(); return r.top > -5 && r.top < innerHeight / 2; } ), `${ s }: Ein Paar von unten liegt oben nebeneinander (${ paar.titel } ${ paar.hash })` );
	await p.click( '[data-schritt="1"]' );
	melde( ( await stand() ).titel === 'Nach 18 Spielen lag 2010/11 um drei Punkte vorn', `${ s }: Ein Spiel weiter (${ ( await stand() ).titel })` );
	await p.focus( '.zwilling__bild input' );
	await p.keyboard.press( 'End' );
	melde( ( await stand() ).n === 34 && await p.getAttribute( '[data-schritt="1"]', 'aria-disabled' ) === 'true', `${ s }: Am Ende geht es nicht weiter` );
	const breit = await p.locator( '.zwilling__flaeche' ).evaluate( ( e ) => e.offsetWidth );
	await p.click( '.zwilling__flaeche', { position: { x: breit * 4.5 / 34, y: 60 } } );
	melde( ( await stand() ).n === 5, `${ s }: Ein Tipp ins Bild wählt das Spiel (${ ( await stand() ).n })` );
	// Wer über das Bild hinwegscrollt, verstellt nichts: Der Browser übernimmt den Finger und meldet „pointercancel“.
	const finger = ( art, x, y ) => p.evaluate( ( [ a, px, py ] ) => { const f = document.querySelector( '.zwilling__flaeche' ), r = f.getBoundingClientRect(); f.setPointerCapture = () => {}; f.dispatchEvent( new PointerEvent( a, { bubbles: true, pointerId: 7, pointerType: 'touch', button: a === 'pointerdown' ? 0 : -1, clientX: r.left + px * r.width, clientY: r.top + py * r.height } ) ); }, [ art, x, y ] );
	await finger( 'pointerdown', .5, .5 );
	const dazwischen = ( await stand() ).n;
	await finger( 'pointercancel', .5, .2 );
	melde( dazwischen === 18 && ( await stand() ).n === 5, `${ s }: Wer über das Bild scrollt, bleibt beim selben Spiel (${ dazwischen }, ${ ( await stand() ).n })` );
	// Links dieselbe Saison wie rechts: Die beiden tauschen.
	await p.selectOption( '#z-a', '1998' );
	melde( ( await stand() ).wahl.join() === '1998,2010', `${ s }: Zweimal dieselbe Saison geht nicht, dann tauschen sie (${ ( await stand() ).wahl })` );
	await p.goto( 'about:blank' );
	await p.goto( BASIS + s + '#1991-1999-38', { waitUntil: 'load' } );
	const lang = await stand();
	melde( gut( lang ) && lang.n === 34 && lang.felder.join() === '38,34', `${ s }: 38 Spieltage und zweite Liga passen auch (${ JSON.stringify( [ lang.n, lang.felder ] ) })` );
	melde( await p.evaluate( () => Object.keys( localStorage ).length + Object.keys( sessionStorage ).length ) === 0, `${ s }: Im Browser bleibt nichts gespeichert` );
	await p.close();
}
// Daten zum Mitnehmen: Jeder Reiter zeigt sein Blatt, jede Datei kommt an und hat so viele Zeilen wie angegeben, ohne Skript steht alles untereinander.
for ( const s of liste( 'DATEN' ) ) {
	const p = await seite( { viewport: { width: 390, height: 844 } } );
	await p.goto( BASIS + s, { waitUntil: 'load' } );
	const stand = () => p.evaluate( () => ( { blatt: [ ...document.querySelectorAll( '.csv__datei' ) ].filter( ( b ) => b.offsetHeight ).map( ( b ) => b.id ).join(), reiter: [ ...document.querySelectorAll( '.csv__reiter [aria-current]' ) ].map( ( a ) => a.hash.slice( 1 ) ).join(), adresse: location.hash.slice( 1 ), quer: document.documentElement.scrollWidth - innerWidth } ) );
	const anfang = await stand(), reiter = await p.$$eval( '.csv__reiter a', ( l ) => l.map( ( a ) => a.hash.slice( 1 ) ) ), daneben = [];
	melde( anfang.blatt === 'ligaspiele' && anfang.reiter === 'ligaspiele' && ! anfang.adresse && anfang.quer <= 0, `${ s }: Zu Beginn liegen die Ligaspiele oben (${ JSON.stringify( anfang ) })` );
	for ( const r of reiter ) {
		await p.click( `.csv__reiter a[href="#${ r }"]` );
		const o = await stand(), sicht = await p.evaluate( ( h ) => { const a = document.querySelector( `.csv__reiter a[href="#${ h }"]` ).getBoundingClientRect(); return a.left >= -1 && a.right <= innerWidth + 1; }, r );
		if ( o.blatt !== r || o.reiter !== r || o.adresse !== r || o.quer > 0 || ! sicht ) daneben.push( `${ r }: ${ JSON.stringify( o ) } ${ sicht }` );
	}
	melde( reiter.length === 9 && ! daneben.length, `${ s }: Jeder Reiter zeigt sein Blatt (${ daneben.join( ' ' ) || reiter.length })` );
	const dateien = await p.evaluate( async () => Promise.all( [ ...document.querySelectorAll( '.csv__alle li a' ) ].map( async ( a ) => { const r = await fetch( a.href ), t = await r.text(); return [ r.status, r.headers.get( 'content-type' ), t.trimEnd().split( '\r\n' ).length - 1, +a.querySelector( 'b' ).firstChild.textContent.replace( /\D/g, '' ), t.split( '\r\n' )[ 0 ].split( ';' ).length ]; } ) ) );
	melde( dateien.length === 9 && dateien.every( ( d ) => d[ 0 ] === 200 && d[ 1 ].startsWith( 'text/csv' ) && d[ 2 ] === d[ 3 ] && d[ 4 ] > 6 ), `${ s }: Alle Dateien kommen an, mit so vielen Zeilen wie angegeben (${ JSON.stringify( dateien.map( ( d ) => d[ 2 ] ) ) })` );
	const [ ab ] = await Promise.all( [ p.waitForEvent( 'download', { timeout: 8000 } ).catch( () => null ), p.click( '.csv__datei:not([hidden]) .knopf' ) ] );
	melde( ab?.suggestedFilename() === `fohlendaten-${ reiter.at( -1 ) }.csv`, `${ s }: Der Knopf lädt die Datei herunter (${ ab?.suggestedFilename() })` );
	await p.goto( 'about:blank' );
	await p.goto( BASIS + s + '#tore', { waitUntil: 'load' } );
	const direkt = await stand();
	melde( direkt.blatt === 'tore' && direkt.reiter === 'tore', `${ s }: Ein Link führt zu seinem Blatt (${ direkt.blatt })` );
	melde( await p.evaluate( () => Object.keys( localStorage ).length + Object.keys( sessionStorage ).length ) === 0, `${ s }: Im Browser bleibt nichts gespeichert` );
	await p.close();
	const ohne = await seite( { viewport: { width: 390, height: 844 }, javaScriptEnabled: false } );
	await ohne.goto( BASIS + s, { waitUntil: 'load' } );
	melde( await ohne.locator( '.csv__datei .knopf >> visible=true' ).count() === 9, `${ s }: Ohne Skript stehen alle Blätter untereinander` );
	await ohne.close();
}
// Die ersten 50 Jahre: Turm, Knöpfe und Adresse zeigen immer dieselbe Tabelle, am Handy rollt nur das Band.
for ( const s of liste( 'FRUEH' ) ) {
	const p = await seite( { viewport: { width: 390, height: 844 } } );
	await p.goto( BASIS + s, { waitUntil: 'load' } );
	const stand = () => p.evaluate( () => ( { blaetter: [ ...document.querySelectorAll( '.frueh__jahr' ) ].filter( ( b ) => b.offsetHeight ).map( ( b ) => b.id ).join(), turm: [ ...document.querySelectorAll( '.frueh__band [aria-current]' ) ].map( ( a ) => a.hash.slice( 1 ) ).join(), adresse: location.hash.slice( 1 ), quer: document.documentElement.scrollWidth - innerWidth } ) );
	const anfang = await stand();
	melde( anfang.blaetter === 's-1919' && anfang.turm === 's-1919' && anfang.quer <= 0, `${ s }: Zu Beginn steht 1919/20 da (${ JSON.stringify( anfang ) })` );
	const tuerme = await p.$$eval( '.frueh__band a', ( l ) => l.map( ( a ) => a.hash.slice( 1 ) ) ), daneben = [];
	for ( const t of tuerme ) {
		await p.click( `.frueh__band a[href="#${ t }"]` );
		const o = await stand(), platz = await p.evaluate( ( id ) => [ 1 + [ ...document.querySelectorAll( `#${ id } tbody tr` ) ].findIndex( ( z ) => z.classList.contains( 'ist-gladbach' ) ), 1 + +document.querySelector( `a[href="#${ id }"] b` ).style.getPropertyValue( '--p' ), +document.querySelector( `a[href="#${ id }"] .screen-reader-text` ).textContent.match( /\d+/ )[ 0 ] ], t );
		if ( o.blaetter !== t || o.turm !== t || o.adresse !== t || new Set( platz ).size !== 1 ) daneben.push( `${ t }: ${ JSON.stringify( o ) } ${ platz }` );
	}
	melde( tuerme.length === 23 && ! daneben.length, `${ s }: Jeder Turm zeigt seine Tabelle (${ daneben.join( ' ' ) || tuerme.length })` );
	const ende = await p.getAttribute( '[data-weiter="1"]', 'aria-disabled' );
	await p.click( '[data-weiter="1"]', { force: true } );
	const bleibt = ( await stand() ).turm;
	await p.click( '[data-weiter="-1"]' );
	melde( ende === 'true' && bleibt === 's-1935' && ( await stand() ).turm === 's-1934', `${ s }: „Davor“ und „Danach“ gehen eine Spielzeit weiter und hören am Ende auf` );
	await p.goto( 'about:blank' );
	await p.goto( BASIS + s + '#s-1928', { waitUntil: 'load' } );
	const direkt = await stand();
	melde( direkt.blaetter === 's-1928' && direkt.turm === 's-1928', `${ s }: Ein Link führt zu seiner Spielzeit (${ direkt.blaetter })` );
	await p.click( '[data-bild]' );
	melde( await p.waitForSelector( 'dialog[open] img, dialog[open] canvas', { timeout: 8000 } ).then( () => true, () => false ), `${ s }: „Als Bild teilen“ zeigt das Bild` );
	await p.keyboard.press( 'Escape' );
	melde( await p.evaluate( () => Object.keys( localStorage ).length + Object.keys( sessionStorage ).length ) === 0, `${ s }: Im Browser bleibt nichts gespeichert` );
	await p.close();
}
for ( const s of liste( 'ORTE' ) ) {
	const gross = await seite( { viewport: { width: 1366, height: 768 } } );
	await gross.goto( BASIS + s, { waitUntil: 'load' } );
	const ziele = await gross.$$eval( '.orte__karte ol a', ( l ) => l.map( ( a ) => a.hash ) ), daneben = [];
	const hier = ( q ) => q.evaluate( () => [ ...document.querySelectorAll( '.orte__karte .ist-hier a[aria-current="location"]' ) ].map( ( a ) => a.hash ).join() );
	for ( const z of ziele ) {
		await gross.click( `.orte__karte a[href$="${ z }"]` );
		await gross.waitForFunction( ( h ) => document.querySelector( '.orte__karte .ist-hier a' )?.hash === h, z, { timeout: 4000 } ).catch( () => daneben.push( z ) );
		const lage = await gross.evaluate( ( h ) => { const o = document.querySelector( h ).getBoundingClientRect(), k = document.querySelector( '.orte__blatt' ).getBoundingClientRect(); return [ o.top, k.top, k.bottom ]; }, z );
		if ( lage[ 0 ] < -5 || lage[ 0 ] > 500 || lage[ 1 ] < 0 || lage[ 2 ] > 768 || await hier( gross ) !== z ) daneben.push( `${ z } (${ lage.map( Math.round ).join( '/' ) })` );
	}
	const punkte = [];
	// Die Kopfleiste fährt ein oder aus, und die Karte rückt nach: erst klicken, wenn der Punkt eine Weile stillsteht.
	const ruhig = async ( q, z ) => {
		for ( let vor = '', still = 0, runde = 0; ; runde++ ) {
			const o = await q.evaluate( ( h ) => { const r = document.querySelector( `.orte__karte a[href$="${ h }"]` ).parentElement.querySelector( 'i' ).getBoundingClientRect(); return [ r.left + r.width / 2, r.top + r.height / 2 ]; }, z );
			still = vor === o.join() ? still + 1 : 0;
			vor = o.join();
			if ( still > 3 || runde > 60 ) return o;
			await q.waitForTimeout( 60 );
		}
	};
	for ( const q of [ gross, await seite( { viewport: { width: 360, height: 640 } } ) ] ) {
		if ( q !== gross ) await q.goto( BASIS + s, { waitUntil: 'load' } );
		for ( const z of ziele ) {
			await q.evaluate( () => { history.replaceState( null, '', location.pathname ); document.querySelector( '#karte' ).scrollIntoView( { behavior: 'instant', block: 'start' } ); } );
			await q.waitForTimeout( 100 );
			const o = await ruhig( q, z );
			await q.mouse.click( ...o );
			await q.waitForFunction( () => location.hash, null, { timeout: 2000 } ).catch( () => {} );
			if ( await q.evaluate( () => location.hash ) !== z ) punkte.push( `${ z } (${ await q.evaluate( ( [ x, y ] ) => [ location.hash, innerWidth, document.elementFromPoint( x, y )?.closest( 'a' )?.hash, scrollY, x | 0, y | 0 ].join( '/' ), o ) })` );
		}
		if ( q !== gross ) await q.close();
	}
	// Mit dem Finger: Der Browser schiebt einen Tipp neben den Punkt gern auf den nächsten Link.
	if ( art !== 'firefox' ) {
		const q = await seite( { viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true } );
		await q.goto( BASIS + s, { waitUntil: 'load' } );
		for ( const z of ziele ) {
			await q.evaluate( () => { history.replaceState( null, '', location.pathname ); document.querySelector( '#karte' ).scrollIntoView( { behavior: 'instant', block: 'start' } ); } );
			await q.waitForTimeout( 100 );
			const o = await ruhig( q, z );
			await q.touchscreen.tap( ...o );
			await q.waitForFunction( () => location.hash, null, { timeout: 2000 } ).catch( () => {} );
			if ( await q.evaluate( () => location.hash ) !== z ) punkte.push( `${ z } mit dem Finger: ${ await q.evaluate( () => location.hash ) }` );
		}
		await q.close();
	}
	melde( ! punkte.length, `${ s }: Auch ein Tipp auf den Punkt führt zum Ort, bei engen Nachbarn zum nächsten (${ punkte.join( ', ' ) || 'alle, am Rechner und am Handy' })` );
	melde( ziele.length === 10 && ! daneben.length, `${ s }: Jeder Name auf der Karte führt zu seinem Ort, und die Karte bleibt stehen (${ daneben.join( ', ' ) || `${ ziele.length } Orte` })` );
	await gross.close();
	const p = await seite( { viewport: { width: 360, height: 640 } } );
	await p.goto( BASIS + s, { waitUntil: 'load' } );
	const fern = [];
	for ( const z of [ ziele[ 2 ], ziele[ 8 ] ] ) {
		await p.click( `${ z } .orte__zurueck` );
		await p.waitForFunction( () => Math.abs( document.querySelector( '#karte' ).getBoundingClientRect().top ) < 120, null, { timeout: 4000 } ).catch( () => fern.push( `${ z } springt nicht` ) );
		if ( await hier( p ) !== z ) fern.push( `${ z } leuchtet nicht, sondern ${ await hier( p ) }` );
	}
	melde( ! fern.length, `${ s }: Am Handy führt „Auf der Karte“ zurück, und der Ort leuchtet (${ fern.join( ', ' ) || 'zwei Orte' })` );
	melde( await p.evaluate( () => Object.keys( localStorage ).length + Object.keys( sessionStorage ).length ) === 0, `${ s }: Im Browser bleibt nichts gespeichert` );
	await p.close();
}
// Samstag, halb vier: Das Skript zeigt dasselbe wie der Server, jedes Feld antippen, alle Spiele zeigen, Uhr, Link, Bild.
for ( const s of liste( 'STUNDEN' ) ) {
	const p = await seite( { viewport: { width: 360, height: 640 } } );
	const glatt = ( t ) => String( t ).replaceAll( '\u2060', '' ).replace( /[\s\u00a0]+/g, ' ' ).trim();
	const lies = ( q = p ) => q.evaluate( () => { const t = document.querySelector( '.stundenplan__tafel' ), x = ( n ) => t.querySelector( `[data-zeigt="${ n }"]` ).textContent; return { titel: x( 'titel' ), uhr: x( 'uhr' ), satz: x( 'satz' ), b: [ ...t.querySelectorAll( '.stundenplan__bilanz b' ) ].map( ( e ) => +e.textContent ), liste: [ ...t.querySelectorAll( '.stundenplan__liste li' ) ].map( ( e ) => `${ e.className } ${ e.textContent } ${ e.querySelector( 'a' )?.pathname }` ), hier: document.querySelector( '[data-feld][aria-pressed="true"]' ).dataset.feld, zeiger: t.querySelector( '.stundenplan__stunde' ).style.transform, bald: t.querySelector( '[data-bald]' )?.hidden === false }; } );
	const ohne = await seite( { viewport: { width: 360, height: 640 }, javaScriptEnabled: false } );
	await ohne.goto( BASIS + s );
	const vorher = await lies( ohne );
	await ohne.close();
	await p.goto( BASIS + s, { waitUntil: 'load' } );
	await p.waitForSelector( '.stundenplan.ist-bereit' );
	const start = await lies();
	melde( glatt( JSON.stringify( vorher ) ) === glatt( JSON.stringify( start ) ) && start.liste.length > 0 && start.liste.length <= 5, `${ s }: Ohne Skript steht dasselbe da (${ start.titel })` );
	const felder = await p.locator( '[data-feld]' ).evaluateAll( ( l ) => l.map( ( k ) => [ k.dataset.feld, k.getAttribute( 'aria-label' ), k.disabled ] ) ), falsch = [];
	for ( const [ f, label, aus ] of felder ) {
		await p.click( `[data-feld="${ f }"]` );
		const x = await lies(), n = +/: (\d+) Spiele?/.exec( glatt( label ) )?.[ 1 ];
		if ( aus || x.hier !== f || ! glatt( label ).startsWith( glatt( x.titel ) ) || x.b.reduce( ( a, c ) => a + c, 0 ) !== n || x.liste.length !== Math.min( 5, n ) || ! x.satz || await p.evaluate( () => location.hash ) !== `#${ f }` ) falsch.push( f );
	}
	melde( felder.length >= 9 && ! falsch.length, `${ s }: Jedes Feld zeigt seine Spiele (${ falsch.join() || `${ felder.length } Felder` })` );
	await p.click( '[data-feld="samstag-halb-vier"]' );
	await p.waitForTimeout( 900 );
	const vier = await lies(), oben = await p.evaluate( () => document.querySelector( '#s-feld' ).getBoundingClientRect().top );
	melde( vier.zeiger === 'rotate(105deg)' && oben >= 0 && oben < 500, `${ s }: Die Uhr steht auf halb vier, und die Tafel ist zu sehen (${ Math.round( oben ) } Pixel)` );
	await p.click( '[data-mehr]' );
	const mehr = ( await lies() ).liste.length, sechste = await p.evaluate( () => document.activeElement.closest( 'li' ) === document.querySelectorAll( '.stundenplan__liste li' )[ 5 ] );
	for ( let i = 0; i < 20 && /zeigen/.test( await p.textContent( '[data-mehr]' ) ) && ! /Weniger/.test( await p.textContent( '[data-mehr]' ) ); i++ ) await p.click( '[data-mehr]' );
	const alle = await lies();
	melde( mehr === 30 && sechste && alle.liste.length === vier.b.reduce( ( a, c ) => a + c, 0 ) && [ 'ist-s', 'ist-u', 'ist-n' ].every( ( k, i ) => alle.liste.filter( ( z ) => z.startsWith( k ) ).length === vier.b[ i ] ), `${ s }: Alle Spiele zeigen, und die Farben passen zur Bilanz (${ alle.liste.length })` );
	await p.click( '[data-mehr]' );
	melde( ( await lies() ).liste.length === 5, `${ s }: Wieder nur die letzten fünf` );
	await p.click( '[data-bild]' );
	melde( await p.locator( 'dialog[open] img' ).first().waitFor( { timeout: 8000 } ).then( () => true, () => false ), `${ s }: Bild zum Teilen` );
	await p.goto( 'about:blank' );
	await p.goto( `${ BASIS }${ s }#freitag-halb-neun` );
	await p.waitForSelector( '.stundenplan.ist-bereit' );
	const frei = await lies();
	await p.goto( 'about:blank' );
	await p.goto( `${ BASIS }${ s }#toString` );
	await p.waitForSelector( '.stundenplan.ist-bereit' );
	melde( frei.titel === 'Freitag, halb neun' && ! frei.bald === ( start.hier !== 'freitag-halb-neun' ) && ( await lies() ).titel === start.titel, `${ s }: Ein geteilter Link öffnet sein Feld, ein unbekannter ändert nichts` );
	melde( await p.evaluate( () => Object.keys( localStorage ).length + Object.keys( sessionStorage ).length ) === 0, `${ s }: Im Browser bleibt nichts gespeichert` );
	await p.close();
}
// Wo stand Gladbach: Das Skript zeigt dasselbe wie der Server, Kästchen antippen, Knöpfe, Farben, Link, Abspielen, Bild.
for ( const s of liste( 'WOSTAND' ) ) {
	const p = await seite( { viewport: { width: 360, height: 640 } } );
	const glatt = ( t ) => String( t ).replaceAll( '\u2060', '' ).replace( /[\s\u00a0]+/g, ' ' ).trim();
	const lies = ( q = p ) => q.evaluate( () => { const t = ( x ) => document.querySelector( `[data-zeigt="${ x }"]` ), f = document.querySelector( '.wostand__feld' ).style; return { jahr: t( 't' ).textContent, nach: t( 'nach' ).textContent, platz: t( 'p' ).textContent, farbe: t( 'p' ).className, satz: t( 's' ).textContent, url: t( 's' ).querySelector( 'a' )?.getAttribute( 'href' ).replace( /^https?:\/\/[^/]+/, '' ), x: f.getPropertyValue( '--x' ), y: f.getPropertyValue( '--y' ) }; } );
	const ohne = await seite( { viewport: { width: 360, height: 640 }, javaScriptEnabled: false } );
	await ohne.goto( BASIS + s );
	const server = await lies( ohne ).catch( () => null );
	await ohne.close();
	await p.goto( BASIS + s, { waitUntil: 'load' } );
	const da = await lies();
	if ( server ) melde( Object.keys( da ).every( ( k ) => glatt( da[ k ] ) === glatt( server[ k ] ) ), `${ s }: Das Skript zeigt dasselbe wie der Server (${ Object.keys( da ).filter( ( k ) => glatt( da[ k ] ) !== glatt( server[ k ] ) ).join() || 'alles gleich' })` );
	const feld = p.locator( '.wostand__feld' ), tippe = async ( x, y ) => { await feld.scrollIntoViewIfNeeded(); const r = await feld.boundingBox(), n = await feld.evaluate( ( e ) => +e.style.getPropertyValue( '--n' ) ); await p.mouse.click( r.x + ( x + .5 ) * r.width / n, r.y + ( y + .5 ) * r.height / 38 ); };
	await tippe( 54, 13 );
	await p.waitForTimeout( 600 );
	const bayern = await lies();
	melde( bayern.jahr === '2019/20' && bayern.platz === '1' && glatt( bayern.satz ).startsWith( '2:1 gegen Bayern am 7. Dezember 2019. Am Ende: Platz 4' ) && bayern.url.endsWith( '/2019-20/gladbach-bayern/' ) && await p.evaluate( () => location.hash ) === '#2019-14', `${ s }: Ein Kästchen antippen (${ bayern.jahr }, ${ glatt( bayern.satz ) })` );
	await tippe( 33, 37 );
	melde( ( await lies() ).jahr === '1998/99' && ( await lies() ).nach === 'Nach 34 Spielen', `${ s }: Unter einer Säule gilt ihr letztes Spiel` );
	await p.click( '[data-saison="-1"]' );
	await p.click( '[data-spiel="-1"]' );
	melde( ( await lies() ).jahr === '1997/98' && ( await lies() ).nach === 'Nach 33 Spielen', `${ s }: Eine Saison und ein Spiel zurück` );
	// Wer über das Bild hinwegscrollt, verstellt nichts: Der Browser übernimmt den Finger und meldet „pointercancel“.
	const finger = ( art, x, y ) => p.evaluate( ( [ a, px, py ] ) => { const f = document.querySelector( '.wostand__feld' ), r = f.getBoundingClientRect(); f.setPointerCapture = () => {}; f.dispatchEvent( new PointerEvent( a, { bubbles: true, pointerId: 7, pointerType: 'touch', button: a === 'pointerdown' ? 0 : -1, clientX: r.left + px * r.width, clientY: r.top + py * r.height } ) ); }, [ art, x, y ] );
	await finger( 'pointerdown', .2, .3 );
	const dazwischen = ( await lies() ).jahr;
	await finger( 'pointercancel', .2, .1 );
	melde( dazwischen !== '1997/98' && ( await lies() ).jahr === '1997/98' && ( await lies() ).nach === 'Nach 33 Spielen', `${ s }: Wer über das Bild scrollt, bleibt beim selben Spiel (${ dazwischen }, ${ ( await lies() ).jahr })` );
	await p.click( 'button[data-nur="5"]' );
	const nur = await p.evaluate( () => [ '5', '0' ].map( ( i ) => getComputedStyle( document.querySelector( `.wostand__feld .st-${ i }` ) ).opacity ).concat( document.querySelector( 'button[data-nur="5"]' ).getAttribute( 'aria-pressed' ) ).join() );
	await p.click( 'button[data-nur="5"]' );
	melde( nur === '1,0.13,true' && await p.evaluate( () => getComputedStyle( document.querySelector( '.wostand__feld .st-0' ) ).opacity ) === '1', `${ s }: Eine Farbe allein und wieder alle (${ nur })` );
	await p.goto( 'about:blank' );
	await p.goto( `${ BASIS }${ s }#1965-1` );
	const erstes = await lies();
	melde( erstes.jahr === '1965/66' && erstes.nach === 'Nach dem ersten Spiel' && glatt( erstes.satz ).startsWith( '1:1 bei Neunkirchen am 14. August 1965.' ), `${ s }: Link auf das erste Spiel (${ glatt( erstes.satz ) })` );
	await p.click( '[data-laufen]' );
	await p.waitForTimeout( 1000 );
	await p.click( '[data-laufen]' );
	const lauf = await lies();
	await p.waitForTimeout( 700 );
	melde( +lauf.y > 1 && ( await lies() ).y === lauf.y && await p.locator( '[data-laufen]' ).textContent() === 'Saison abspielen', `${ s }: Abspielen und Anhalten (${ lauf.nach })` );
	await p.click( '[data-bild]' );
	melde( await p.locator( 'dialog[open] img' ).first().waitFor( { timeout: 8000 } ).then( () => true, () => false ), `${ s }: Bild zum Teilen` );
	melde( await p.evaluate( () => Object.keys( localStorage ).length + Object.keys( sessionStorage ).length ) === 0, `${ s }: Im Browser bleibt nichts gespeichert` );
	await p.close();
}
// Wie ging das aus: Das Skript zeigt dasselbe wie der Server, Knöpfe, Regler, Beispiele, Ort, Filter, Link, seltener Stand, Bild.
for ( const s of liste( 'AUSGANG' ) ) {
	const p = await seite( { viewport: { width: 360, height: 640 } } );
	const glatt = ( t ) => String( t ).replaceAll( '\u2060', '' ).replace( /[\s\u00a0]+/g, ' ' ).trim();
	const lies = ( q = p ) => q.evaluate( () => { const t = ( x ) => document.querySelector( x ).textContent; return { stand: t( '.ausgang__stand' ), titel: t( '#a-titel' ), satz: t( '.ausgang__satz' ), zahlen: t( '.ausgang__zahlen' ), liste: document.querySelector( '[data-liste]' ).textContent, wege: [ ...document.querySelectorAll( '[data-liste] a' ) ].map( ( a ) => a.pathname + a.search ).join(), enden: document.querySelector( '[data-enden]' ).textContent, ueber: t( '[data-listentitel]' ), bild: [ ...document.querySelectorAll( '.ausgang__strom path' ) ].map( ( w ) => w.getAttribute( 'class' ) + w.getAttribute( 'd' ) ).join( '|' ), anker: location.hash, regler: document.querySelector( '.ausgang__feld input' ).value }; } );
	const ohne = await seite( { viewport: { width: 360, height: 640 }, javaScriptEnabled: false } );
	await ohne.goto( BASIS + s );
	const server = await lies( ohne ).catch( () => null );
	await ohne.close();
	await p.goto( BASIS + s, { waitUntil: 'load' } );
	const da = await lies();
	if ( server ) melde( Object.keys( da ).every( ( k ) => glatt( da[ k ] ) === glatt( server[ k ] ) ), `${ s }: Das Skript zeigt dasselbe wie der Server (${ Object.keys( da ).filter( ( k ) => glatt( da[ k ] ) !== glatt( server[ k ] ) ).join() || 'alles gleich' })` );
	await p.click( '[data-feld="die"][data-schritt="1"]' );
	await p.click( '[data-feld="m"][data-schritt="-1"]' );
	await p.waitForTimeout( 500 );
	const eins = await lies();
	melde( eins.stand === 'Nach 59 Minuten 1:1' && eins.anker === '#59-1-1' && eins.regler === '59' && /^\d+-mal stand es so$/.test( glatt( eins.titel ) ), `${ s }: Knöpfe stellen Minute und Tore (${ eins.stand }, ${ eins.titel })` );
	await p.locator( '.ausgang__feld input' ).focus();
	await p.keyboard.press( 'ArrowRight' );
	melde( ( await lies() ).stand === 'Nach 60 Minuten 1:1', `${ s }: Der Regler geht mit den Pfeiltasten` );
	await p.click( '[data-stand="45-0-2"]' );
	const pause = await lies();
	melde( pause.stand === 'Zur Pause 0:2' && / davon hat Gladbach noch gewonnen, zuletzt am /.test( pause.satz ), `${ s }: Beispiel (${ pause.satz })` );
	await p.click( '[data-ort="a"]' );
	const weg = await lies(), zahl = ( x ) => x.zahlen.match( /\d+/g ).reduce( ( a, b ) => a + +b, 0 );
	await p.click( '[data-ort="h"]' );
	melde( weg.stand === 'Zur Pause 0:2, auswärts' && zahl( weg ) + zahl( await lies() ) === zahl( pause ), `${ s }: Zu Hause und auswärts ergeben zusammen alle` );
	await p.click( '[data-ort=""]' );
	await p.click( '[data-wie="2"]' );
	const nur = await p.evaluate( () => [ ...document.querySelectorAll( '[data-liste] b' ) ].every( ( b ) => b.className === 'ist-n' ) );
	melde( nur && / davon verloren$/.test( ( await lies() ).ueber ), `${ s }: Der Filter zeigt nur Niederlagen` );
	if ( await p.locator( '[data-mehr]' ).isVisible() ) {
		await p.click( '[data-mehr]' );
		melde( await p.evaluate( () => document.querySelectorAll( '[data-liste] li' ).length === parseInt( document.querySelector( '[data-listentitel]' ).textContent, 10 ) && !! document.activeElement.closest( '[data-liste]' ) ), `${ s }: „Alle zeigen“ zeigt alle, der Fokus geht mit` );
	}
	await p.goto( 'about:blank' ); await p.goto( BASIS + s + '#3-9-9', { waitUntil: 'load' } );
	const nie = await lies();
	melde( nie.titel === 'So stand es noch nie' && nie.ueber === 'Kein Spiel' && nie.bild === '', `${ s }: Ein Stand, den es nie gab` );
	await p.goto( 'about:blank' ); await p.goto( BASIS + s + '#99-1-x', { waitUntil: 'load' } );
	melde( ( await lies() ).stand === da.stand, `${ s }: Ein kaputter Link zeigt den Anfang` );
	await p.click( '[data-bild]' );
	await p.waitForSelector( 'dialog[open] img[src^="blob:"]' );
	melde( /weitergingen/.test( await p.getAttribute( 'dialog img', 'alt' ) ), `${ s }: Bild zum Teilen` );
	if ( process.env.AUSGANGBILD ) await p.locator( 'dialog img' ).evaluate( async ( i ) => { const r = new FileReader(), x = await ( await fetch( i.src ) ).blob(); return new Promise( ( ja ) => { r.onload = () => ja( r.result ); r.readAsDataURL( x ); } ); } ).then( async ( u ) => ( await import( 'node:fs' ) ).writeFileSync( process.env.AUSGANGBILD, Buffer.from( u.split( ',' )[ 1 ], 'base64' ) ) );
	melde( await p.evaluate( () => localStorage.length + sessionStorage.length + document.cookie.length ) === 0, `${ s }: Im Browser bleibt nichts liegen` );
	await p.keyboard.press( 'Escape' );
	await p.evaluate( () => document.querySelector( '[data-stand="45-0-2"]' ).scrollIntoView( { block: 'center' } ) );
	await p.click( '[data-stand="45-0-2"]' );
	melde( await p.waitForFunction( () => { const r = document.querySelector( '#a-titel' ).getBoundingClientRect(); return r.top > 60 && r.bottom < innerHeight; }, null, { timeout: 4000 } ).then( () => true, () => false ), `${ s }: Wer auf dem Handy ein Beispiel antippt, sieht die Antwort` );
	await p.close();
}
// Über wie viele Ecken: Das Skript baut dieselbe Treppe wie der Server, Suche, anderer Weg, Link, Kürzel vom Steckbrief, niemand verbunden, Bild.
for ( const s of liste( 'ECKEN' ) ) {
	const p = await seite( { viewport: { width: 320, height: 640 } } );
	await p.goto( BASIS + s, { waitUntil: 'load' } );
	const lies = ( w = p ) => w.evaluate( () => ( { titel: document.querySelector( '#e-zahl' ).textContent, satz: document.querySelector( '.ecken__satz' ).textContent.replace( /\u00a0/g, ' ' ), namen: [ ...document.querySelectorAll( '.ecken__plan h3' ) ].map( ( e ) => e.textContent ), wahl: [ ...document.querySelectorAll( '[data-wer] b' ) ].map( ( e ) => e.textContent ), anker: location.hash, da: document.activeElement.id, anders: ! document.querySelector( '[data-anders]' ).hidden, bild: ! document.querySelector( '[data-bild]' ).hidden } ) );
	const treppe = ( w ) => w.evaluate( () => document.querySelector( '.ecken__plan' ).innerHTML.replace( /&nbsp;|\s+/g, ' ' ).replace( /<(?:img|span) class="gesicht[^>]*>(?:[^<]<\/span>)?/g, '' ) );
	const erst = await lies(), vomServer = await treppe( p );
	melde( /^(?:\S+ Ecken|Eine Ecke)$/.test( erst.titel ) && erst.namen[ 0 ] === erst.wahl[ 0 ] && erst.namen.at( -1 ) === erst.wahl[ 1 ] && erst.namen.length > 3 && ! erst.anker, `${ s }: ${ erst.titel } (${ erst.namen.join( ', ' ) })` );
	const q = await seite( { viewport: { width: 390, height: 844 } } );
	await q.goto( `${ BASIS + s }#guenter-netzer+marco-reus`, { waitUntil: 'load' } );
	const gleich = await treppe( q );
	melde( gleich === vomServer && ( await lies( q ) ).satz === erst.satz, `${ s }: Das Skript baut dieselbe Treppe wie der Server` );
	await p.click( '[data-wer="1"]' );
	const auf = await p.evaluate( () => ( { frage: document.activeElement.textContent, n: document.querySelectorAll( '[data-nimm]' ).length, auf: document.querySelector( '[data-wer="1"]' ).getAttribute( 'aria-expanded' ) } ) );
	await p.fill( '#e-suche', 'netzer' );
	const schon = await p.textContent( '.ecken__leute' );
	await p.fill( '#e-suche', 'simonsen' );
	await p.press( '#e-suche', 'Enter' );
	const neu = await lies();
	melde( auf.frage === 'Zu wem soll es gehen?' && auf.n === 12 && auf.auf === 'true' && schon === 'Der ist schon ausgewählt.' && neu.wahl[ 1 ] === 'Allan Simonsen' && neu.titel === 'Keine Ecke' && neu.namen.length === 2 && neu.da === 'e-zahl' && neu.anker === '#guenter-netzer+allan-simonsen' && ! neu.anders, `${ s }: Suche und Enter wählen Simonsen, der stand mit Netzer im Kader (${ neu.satz })` );
	await p.click( '[data-paar]:nth-child(1)' );
	const paar = await lies(), wege = [ paar.namen.join() ];
	for ( let i = 0; i < 6; i++ ) { await p.click( '[data-anders]' ); wege.push( ( await lies() ).namen.join() ); }
	const letzter = await lies();
	melde( paar.anders && wege.slice( 1 ).every( ( w, i ) => w !== wege[ i ] ) && new Set( wege ).size > 3 && letzter.namen.length === paar.namen.length && letzter.titel === paar.titel, `${ s }: „Anderer Weg“ zeigt immer einen anderen, gleich kurzen (${ new Set( wege ).size } verschiedene bei ${ wege.length } Mal)` );
	await q.goto( 'about:blank' );
	await q.goto( BASIS + s + letzter.anker, { waitUntil: 'load' } );
	const fremd = await lies( q );
	melde( fremd.namen.join() === letzter.namen.join(), `${ s }: Der Link führt zu genau diesem Weg` );
	await p.click( '[data-zufall]' );
	const zufall = await lies();
	melde( zufall.namen.length > 2 && zufall.wahl[ 0 ] !== zufall.wahl[ 1 ], `${ s }: Zwei zufällige (${ zufall.wahl.join( ' und ' ) }: ${ zufall.titel })` );
	await q.goto( BASIS + s + '#edmund-pulheim', { waitUntil: 'load' } );
	await q.reload( { waitUntil: 'load' } );
	const allein = await lies( q );
	melde( allein.titel === 'Kein Weg' && /Edmund Pulheim/.test( allein.satz ) && ! allein.namen.length && ! allein.bild && ! allein.anders, `${ s }: Wer keinen Mitspieler im Archiv hat, hat keinen Weg` );
	await q.goto( BASIS + s + '#gibt-es+nicht', { waitUntil: 'load' } );
	await q.reload( { waitUntil: 'load' } );
	melde( ( await lies( q ) ).namen.join() === erst.namen.join(), `${ s }: Ein kaputter Link zeigt den Anfang` );
	await q.close();
	await p.click( '[data-bild]' );
	await p.waitForSelector( 'dialog[open] img[src^="blob:"]' );
	melde( ( await p.getAttribute( 'dialog img', 'alt' ) ).includes( zufall.wahl[ 0 ] ), `${ s }: Bild zum Teilen mit dem Weg` );
	if ( process.env.ECKENBILD ) await p.locator( 'dialog img' ).evaluate( async ( i ) => { const r = new FileReader(), x = await ( await fetch( i.src ) ).blob(); return new Promise( ( ja ) => { r.onload = () => ja( r.result ); r.readAsDataURL( x ); } ); } ).then( async ( u ) => ( await import( 'node:fs' ) ).writeFileSync( process.env.ECKENBILD, Buffer.from( u.split( ',' )[ 1 ], 'base64' ) ) );
	melde( await p.evaluate( () => ! Object.keys( localStorage ).some( ( k ) => /eck/i.test( k ) ) && ! Object.keys( sessionStorage ).some( ( k ) => /eck/i.test( k ) ) ), `${ s }: Im Browser wird nichts gespeichert` );
	await p.close();
}
// Rätsel des Tages: falsch raten gibt Hinweise und engt den Regler ein, der Stand übersteht das Neuladen, die Serie zählt weiter.
// Übergang: Das Foto wandert von der Startseite in den Beitrag und zurück. Firefox kann das noch nicht und wechselt einfach die Seite.
{
	const p = await seite( { viewport: { width: 390, height: 844 } } );
	await p.addInitScript( () => addEventListener( 'pagereveal', ( e ) => {
		const v = e.viewTransition;
		v?.ready.then( () => { sessionStorage.weg = ( sessionStorage.weg || '' ) + ( document.getAnimations().some( ( a ) => a.effect.pseudoElement === '::view-transition-group(foto)' ) ? 'foto ' : 'nichts ' ); }, () => { sessionStorage.weg = ( sessionStorage.weg || '' ) + 'abgebrochen '; } );
	} ) );
	await p.goto( BASIS + '/', { waitUntil: 'load' } );
	const link = p.locator( 'main .zeile' ).filter( { has: p.locator( 'img' ) } ).locator( 'a' ).first();
	if ( await link.count() ) {
		const kann = await p.evaluate( () => 'onpagereveal' in window && CSS.supports( 'view-transition-name: a' ) );
		await link.scrollIntoViewIfNeeded();
		await link.click();
		await p.waitForSelector( '.auftakt' );
		await p.waitForTimeout( 900 );
		const hin = p.url();
		await p.goBack( { waitUntil: 'load' } );
		await p.waitForTimeout( 900 );
		const weg = await p.evaluate( () => sessionStorage.weg || '' ), rest = await p.evaluate( () => [ ...document.images ].filter( ( b ) => b.style.viewTransitionName ).length );
		melde( hin !== BASIS + '/' && ! rest && ( ! kann || weg === 'foto foto ' ), `Übergang: Das Foto wandert hin und zurück (${ kann ? weg.trim() : 'Browser ohne Übergänge' })` );
	}
	await p.close();
}
for ( const s of liste( 'RAETSEL' ) ) {
	const p = await seite( { viewport: { width: 320, height: 640 } } );
	await p.goto( BASIS + s, { waitUntil: 'load' } );
	const r = await p.evaluate( () => JSON.parse( document.querySelector( '[data-raetsel]' ).dataset.raetsel ) );
	const rate = async ( j ) => { await p.evaluate( ( j ) => { const i = document.querySelector( '#r-jahr' ); i.value = j; i.dispatchEvent( new Event( 'input', { bubbles: true } ) ); }, j ); await p.click( '.raetsel__tipp .knopf' ); };
	const lies = () => p.evaluate( () => ( { hinweise: document.querySelectorAll( '.raetsel__hinweise > div:not([hidden])' ).length, versuche: [ ...document.querySelectorAll( '.raetsel__versuche li:not(.ist-offen)' ) ].map( ( l ) => l.className ), urteil: document.querySelector( '[data-urteil]' ).textContent, offen: ! document.querySelector( '.raetsel__tipp' ).hidden, loesung: ! document.querySelector( '.raetsel__loesung' ).hidden, wahl: +document.querySelector( '#r-jahr' ).value, breit: document.documentElement.scrollWidth, quer: [ ...document.querySelectorAll( '.raetsel__versuche b' ) ].filter( ( b ) => b.scrollWidth > b.clientWidth + 1 || b.getBoundingClientRect().right > b.parentElement.getBoundingClientRect().right ).length, bilanz: document.querySelector( '.raetsel__bilanz' ).textContent } ) );
	const start = await lies(), falsch = ( r.loesung > ( r.von + r.bis ) / 2 ? [ r.von, r.von + 1, r.von + 2, r.von + 3 ] : [ r.bis, r.bis - 1, r.bis - 2, r.bis - 3 ] );
	melde( start.offen && ! start.loesung && start.hinweise === 0 && start.versuche.length === 0, `${ s }: Am Anfang ist nichts verraten` );
	await rate( falsch[ 0 ] ); await rate( falsch[ 1 ] );
	const zwei = await lies();
	melde( zwei.hinweise === 2 && zwei.versuche.join() === 'ist-falsch,ist-falsch' && zwei.breit === 320 && ! zwei.quer, `${ s }: Zwei falsche Versuche, zwei Hinweise, nichts läuft über` );
	await rate( falsch[ 0 ] > r.loesung ? r.bis : r.von );
	melde( ( await lies() ).versuche.length === 3, `${ s }: Der Regler bleibt im offenen Bereich` );
	await p.reload( { waitUntil: 'load' } );
	const neu = await lies();
	melde( neu.versuche.length === 3 && neu.offen, `${ s }: Neu geladen, der Stand ist noch da` );
	const vorn = async () => { await p.goto( BASIS + '/', { waitUntil: 'load' } ); const t = await p.evaluate( () => document.querySelector( '[data-raetsel-nr]' )?.innerText.replace( /\s+/g, ' ' ) || '' ); await p.goto( BASIS + s, { waitUntil: 'load' } ); return t; };
	const eins = await vorn();
	melde( eins.includes( 'Einen Versuch hast du noch.' ) && eins.includes( 'Weiterraten' ), `${ s }: Die Startseite kennt den angefangenen Stand` );
	await rate( r.loesung );
	const ende = await lies();
	melde( ! ende.offen && ende.loesung && ende.urteil === 'Richtig im letzten Versuch' && ende.versuche.at( -1 ) === 'ist-richtig' && await p.evaluate( () => document.activeElement.tagName ) === 'H2', `${ s }: Gelöst (${ ende.urteil })` );
	const fertig = await vorn();
	melde( fertig.includes( 'Heute gelöst, mit 4 Versuchen.' ) && /Gesicht erkennen|Torjäger erraten/.test( fertig ), `${ s }: Die Startseite kennt das gelöste Rätsel und schickt weiter zum nächsten` );
	// So sieht der Speicher aus, wenn gestern gelöst wurde.
	await p.evaluate( ( nr ) => localStorage.setItem( 'fd-raetsel', JSON.stringify( { nr: nr - 1, tipps: [], gespielt: 4, geloest: 3, serie: 2, zuletzt: nr - 1 } ) ), r.nr );
	await p.reload( { waitUntil: 'load' } );
	await p.keyboard.press( 'Tab' );
	await p.focus( '#r-jahr' );
	const w = ( await lies() ).wahl;
	await p.keyboard.press( 'ArrowLeft' );
	melde( ( await lies() ).wahl < w, `${ s }: Pfeiltasten bewegen den Regler` );
	await rate( r.loesung );
	const serie = await lies();
	melde( serie.urteil === 'Richtig im ersten Versuch' && serie.bilanz === '3 Tage in Folge gelöst. Insgesamt 4 von 5 Rätseln.', `${ s }: Serie zählt (${ serie.bilanz })` );
	await p.evaluate( () => localStorage.clear() );
	await p.reload( { waitUntil: 'load' } );
	for ( const f of falsch.map( ( x, i ) => Math.abs( x - r.loesung ) ? x : x + i ) ) await rate( f );
	const aus = await lies();
	melde( aus.loesung && aus.urteil === 'Diesmal nicht. Es war', `${ s }: Nach vier falschen Versuchen steht die Lösung da` );
	await p.close();
}
// Die beiden anderen Rätsel: Wer ist das? Wer traf so? Nach jedem falschen Namen ein Hinweis, der Stand bleibt nach dem Neuladen, und die Rätsel überschreiben sich nicht.
for ( const s of liste( 'RAETSEL' ) ) for ( const [ ort, feld ] of [ [ '#gesicht', 'bild' ], [ '#torjaeger', 'wer' ] ] ) {
	const p = await seite( { viewport: { width: 390, height: 844 } } );
	await p.goto( BASIS + s, { waitUntil: 'load' } );
	// Ohne das Plugin mit den Fotos gibt es kein Gesicht.
	if ( ! await p.$( ort ) ) { if ( feld === 'wer' ) melde( false, `${ s }: Der Torjäger fehlt` ); await p.close(); continue; }
	const r = await p.evaluate( ( o ) => { const f = document.querySelector( o ); return { ...JSON.parse( f.dataset.werwars ), namen: [ ...f.querySelectorAll( '[data-wer]' ) ].map( ( k ) => k.dataset.wer ), alt: f.querySelector( 'img' )?.alt || '' }; }, ort ), falsch = r.namen.filter( ( n ) => n !== r.loesung );
	const rate = async ( n ) => { await p.click( `${ ort } [data-wer="${ n }"]`, { force: true } ); await p.waitForTimeout( 450 ); };
	const lies = () => p.evaluate( ( o ) => { const f = document.querySelector( o ); return { hinweise: f.querySelectorAll( '.raetsel__hinweise > div:not([hidden])' ).length, falsch: f.querySelectorAll( '.ist-falsch' ).length, richtig: f.querySelectorAll( '.ist-richtig' ).length, loesung: ! f.querySelector( '.werwars__loesung' ).hidden, urteil: f.querySelector( '[data-urteil]' ).textContent, fokus: document.activeElement.tagName + ' ' + ( document.activeElement.dataset.wer || '' ), stand: JSON.parse( localStorage.getItem( 'fd-raetsel' ) || '{}' ), quer: document.documentElement.scrollWidth > innerWidth }; }, ort );
	const start = await lies();
	melde( r.namen.length === 12 && ! start.hinweise && ! start.falsch && ! start.loesung && ! start.stand[ feld ], `${ s }${ ort }: Zwölf Namen zur Wahl, nichts verraten, nichts gespeichert` );
	if ( feld === 'bild' ) melde( r.alt.startsWith( 'Der Gesuchte' ), `${ s }${ ort }: Die Beschreibung des Fotos nennt keinen Namen (${ r.alt.slice( 0, 50 ) })` );
	const griff = () => p.evaluate( ( o ) => getComputedStyle( document.querySelector( `${ o } img` ) ).pointerEvents, ort ), zu = feld === 'bild' && await griff();
	await rate( falsch[ 0 ] ); await rate( falsch[ 0 ] ); await rate( falsch[ 1 ] );
	const zwei = await lies();
	melde( zwei.hinweise === 2 && zwei.falsch === 2 && ! zwei.loesung && zwei.fokus === `BUTTON ${ falsch[ 1 ] }` && ! zwei.quer, `${ s }${ ort }: Zwei falsche Namen, zwei Hinweise, derselbe Name zählt nicht doppelt (${ zwei.fokus })` );
	const nachbar = ( ort === '#gesicht' ? '#torjaeger' : '#gesicht' ) + ' [data-wer]';
	if ( await p.$( nachbar ) ) { await p.locator( nachbar ).first().click(); await p.waitForTimeout( 450 ); }
	await p.click( '.raetsel__tipp .knopf' );
	await p.reload( { waitUntil: 'load' } );
	const neu = await lies(), fremd = neu.stand[ feld === 'wer' ? 'bild' : 'wer' ];
	melde( neu.falsch === 2 && neu.stand.tipps?.length === 1 && neu.stand[ feld ]?.tipps.length === 2 && ( ! await p.$( nachbar ) || fremd?.tipps.length === 1 ), `${ s }${ ort }: Alle Rätsel merken sich ihren Stand nebeneinander` );
	await rate( r.loesung );
	const ende = await lies();
	melde( ende.loesung && ende.richtig === 1 && ! ende.hinweise && ende.urteil === 'Richtig im dritten Versuch' && ende.fokus === 'H3 ', `${ s }${ ort }: Erkannt (${ ende.urteil })` );
	if ( feld === 'bild' ) melde( zu === 'none' && await griff() === 'auto', `${ s }${ ort }: Das Foto lässt sich erst nach der Lösung anfassen, sonst verriete das Menü den Dateinamen` );
	await rate( falsch[ 2 ] );
	melde( ( await lies() ).falsch === 2, `${ s }${ ort }: Danach zählt kein Tipp mehr` );
	await p.evaluate( () => localStorage.clear() );
	await p.reload( { waitUntil: 'load' } );
	for ( const n of falsch.slice( 0, 4 ) ) await rate( n );
	const aus = await lies();
	melde( aus.loesung && aus.richtig === 1 && aus.urteil === `Diesmal nicht. Es ${ feld === 'wer' ? 'war' : 'ist' }`, `${ s }${ ort }: Nach vier falschen Namen steht der richtige da` );
	await p.close();
}
// Fachbegriffe: Antippen öffnet die Erklärung, Escape schließt sie und der Fokus kommt zurück.
for ( const s of liste( 'BEGRIFF' ) ) {
	for ( const [ w, h ] of [ [ 390, 844 ], [ 1366, 768 ] ] ) {
		const p = await seite( { viewport: { width: w, height: h } } );
		await p.goto( BASIS + s, { waitUntil: 'load' } );
		const l = p.locator( 'a.begriff' ).first();
		await l.click();
		const auf = await p.evaluate( () => { const k = document.querySelector( '.begriff-karte:popover-open' )?.getBoundingClientRect(); return k && k.height > 60 && k.left >= 0 && k.right <= innerWidth + 1 && k.top >= 0 && k.bottom <= innerHeight + 1; } );
		await p.keyboard.press( 'Escape' );
		await p.waitForTimeout( 100 );
		const zu = await p.evaluate( () => [ ! document.querySelector( '.begriff-karte:popover-open' ), location.hash ] );
		melde( auf && zu[ 0 ] && ! zu[ 1 ], `${ s } ${ w }: Fachbegriff geht im Bild auf und wieder zu` );
		// Safari überspringt Links mit der Tabtaste, wenn man es nicht umstellt.
		if ( art !== 'webkit' ) {
			await l.focus();
			await p.keyboard.press( 'Enter' );
			for ( let i = 0; i < 3; i++ ) await p.keyboard.press( 'Tab' );
			const raus = await p.evaluate( () => { const wort = document.querySelector( 'a.begriff' ), da = document.activeElement; return [ ! document.querySelector( '.begriff-karte:popover-open' ), ! da.closest( '.begriff-karte' ) && da !== document.body && !! ( wort.compareDocumentPosition( da ) & 4 ), [ ...document.querySelectorAll( '.entry-content a' ) ].indexOf( da ) === 1 || ! document.querySelectorAll( '.entry-content a' )[ 1 ] ].join(); } );
			melde( raus.startsWith( 'true,true' ), `${ s } ${ w }: Mit Tab geht es hinter dem Wort weiter (${ raus })` );
		}
		await p.close();
	}
}
// Spieler: Übersicht sortieren, die Reihenfolge überlebt das Neuladen.
for ( const s of liste( 'SPIELER' ) ) {
	const p = await seite( { viewport: { width: 390, height: 844 } } );
	await p.goto( BASIS + s, { waitUntil: 'load' } );
	const lies = () => p.evaluate( () => [ ...document.querySelectorAll( '.profis__liste li' ) ].filter( ( z ) => z.checkVisibility() ).map( ( z ) => ( { ...z.dataset, zahl: z.querySelector( 'em' ).textContent.trim() } ) ) );
	const koepfe = () => p.evaluate( () => [ ...document.querySelectorAll( '.profis__liste h2' ) ].filter( ( h ) => h.checkVisibility() ).length );
	const vorher = await lies();
	for ( const [ art, feld, ab ] of [ [ 'min', 'min', -1 ], await p.$( '[data-sort="note"]' ) ? [ 'note', 'note', -1 ] : [ 'tore', 'tore', -1 ], [ 'alter', 'alter', -1 ], [ 'vertrag', 'vertrag', 1 ] ] ) {
		await p.click( `[data-sort="${ art }"]` );
		const z = await lies(), mit = z.map( ( d ) => +d[ feld ] ).filter( Boolean );
		melde( z.length === vorher.length && await koepfe() === 0 && mit.every( ( w, i ) => ! i || ab * ( w - mit[ i - 1 ] ) >= 0 ) && z.slice( mit.length ).every( ( d ) => ! +d[ feld ] ), `${ s }: sortiert nach ${ art } (${ z[ 0 ].zahl } bis ${ z[ mit.length - 1 ].zahl })` );
	}
	for ( const w of [ 390, 820, 1366 ] ) {
		await p.setViewportSize( { width: w, height: 844 } );
		const weg = await p.evaluate( () => { const r = ( q ) => [ ...document.querySelectorAll( q ) ].find( ( e ) => e.checkVisibility() ).getBoundingClientRect(), a = r( '.profis__spiele' ), b = r( '.profis__liste li i' ); return Math.round( Math.max( Math.abs( a.left - b.left ), Math.abs( a.right - b.right ) ) ); } );
		melde( weg < 2, `${ s } ${ w }: Sortiert stehen S, U und N über den Säulen${ weg < 2 ? '' : `, ${ weg } px daneben` }` );
	}
	await p.setViewportSize( { width: 390, height: 844 } );
	await p.reload( { waitUntil: 'load' } );
	melde( await p.getAttribute( '[data-sort="vertrag"]', 'aria-pressed' ) === 'true' && await koepfe() === 0, `${ s }: Die Reihenfolge ist nach dem Neuladen noch da` );
	await p.click( '[data-sort="teil"]' );
	melde( JSON.stringify( await lies() ) === JSON.stringify( vorher ) && await koepfe() === 4, `${ s }: zurück zur Ordnung nach Position` );
	// Wer den Kader verlassen hat, steht weiter im Archiv. Die alte Adresse führt dorthin, eine erfundene nicht.
	const fort = await p.request.get( BASIS + s + 'guenter-netzer/' ), nie = await p.request.get( BASIS + s + 'gibt-es-nicht/' );
	melde( fort.status() === 200 && new URL( fort.url() ).pathname === '/gladbacher/guenter-netzer/' && nie.status() === 404, `${ s }: Die Adresse eines früheren Spielers führt ins Archiv (${ fort.status() } ${ new URL( fort.url() ).pathname }, ${ nie.status() })` );
	await p.close();
}
// Ein Spieler: Jede angetippte Säule zeigt dasselbe Spiel wie die Liste.
for ( const s of liste( 'PROFI' ) ) {
	const p = await seite( { viewport: { width: 390, height: 844 } } );
	await p.goto( BASIS + s, { waitUntil: 'load' } );
	const r = await p.evaluate( () => [ ...document.querySelectorAll( '.einsatz [data-i]' ) ].map( ( z ) => {
		z.click();
		const li = document.getElementById( `p-${ z.dataset.i }` ), karte = document.querySelector( '.profi__karte' );
		return z.classList.contains( 'ist-da' ) && document.querySelectorAll( '.einsatz .ist-da' ).length === 1 && karte.querySelector( 'b' ).textContent === li.querySelector( 'b' ).textContent && li.textContent.includes( karte.querySelector( '[data-gegen]' ).textContent ) && karte.querySelector( '[data-text]' ).textContent.startsWith( li.querySelector( 'small' ).textContent );
	} ) );
	melde( r.length > 10 && r.every( Boolean ), `${ s }: ${ r.filter( Boolean ).length } von ${ r.length } Spielen lassen sich antippen` );
	await p.close();
}
// Vergleich: Eine neue Auswahl lädt sofort, zweimal derselbe tauscht die Seiten, nach „Zurück“ passen Auswahl und Zahlen zusammen.
for ( const s of liste( 'ZWEI' ) ) {
	const p = await seite( { viewport: { width: 390, height: 844 } } );
	await p.goto( BASIS + s, { waitUntil: 'load' } );
	const wer = () => p.evaluate( () => [ ...document.querySelectorAll( '.zweikampf select' ) ].map( ( w ) => w.value ).join() + '|' + [ ...document.querySelectorAll( '.zweikampf__namen a' ) ].map( ( a ) => a.href.split( '/' ).at( -2 ) ).join() );
	const [ a, b1 ] = ( await wer() ).split( '|' )[ 0 ].split( ',' );
	const dritter = await p.evaluate( ( da ) => [ ...document.querySelectorAll( '#w-b option' ) ].map( ( o ) => o.value ).find( ( w ) => ! da.includes( w ) ), [ a, b1 ] );
	// Wer mit Maus oder Finger auswählt, hat das Feld vorher berührt.
	const tippe = async ( feld, wert ) => { await p.dispatchEvent( feld, 'pointerdown' ); await p.selectOption( feld, wert ); };
	await Promise.all( [ p.waitForURL( ( u ) => u.search.includes( dritter ) ), tippe( '#w-b', dritter ) ] );
	await p.waitForLoadState( 'load' );
	melde( await wer() === `${ a },${ dritter }|${ a },${ dritter }`, `${ s }: Eine neue Auswahl lädt sofort (${ dritter })` );
	await Promise.all( [ p.waitForURL( ( u ) => u.searchParams.get( 'a' ) === dritter ), tippe( '#w-a', dritter ) ] );
	await p.waitForLoadState( 'load' );
	melde( await wer() === `${ dritter },${ a }|${ dritter },${ a }`, `${ s }: Zweimal derselbe tauscht die Seiten` );
	await p.goBack( { waitUntil: 'load' } );
	await p.waitForTimeout( 100 );
	const w = ( await wer() ).split( '|' );
	melde( w[ 0 ] === w[ 1 ], `${ s }: Nach „Zurück“ passen Auswahl und Zahlen zusammen (${ w[ 0 ] })` );
	// Mit der Tastatur geht es Name für Name weiter. Erst der Knopf lädt, und er ist mit der Tabtaste der nächste nach den Feldern.
	await p.goto( BASIS + s, { waitUntil: 'load' } );
	const ohne = await p.locator( '.zweikampf form .knopf' ).isVisible(), alt = p.url();
	await p.focus( '#w-b' );
	for ( let i = 0; i < 3; i++ ) { await p.keyboard.press( 'Shift' ); await p.evaluate( ( i ) => { const w = document.querySelector( '#w-b' ); w.selectedIndex = ( w.selectedIndex + 1 ) % w.options.length; w.dispatchEvent( new Event( 'change', { bubbles: true } ) ); }, i ); }
	await p.waitForTimeout( 300 );
	const ziel = await p.evaluate( () => [ ...document.querySelectorAll( '.zweikampf select' ) ].map( ( f ) => f.value ).join() ), blieb = p.url() === alt && await p.evaluate( () => document.activeElement.id === 'w-b' );
	await p.focus( '.zweikampf form .knopf' );
	await Promise.all( [ p.waitForURL( ( u ) => u.href !== alt ), p.keyboard.press( 'Enter' ) ] );
	await p.waitForLoadState( 'load' );
	const titel = await p.title(), namen = await p.evaluate( () => [ ...document.querySelectorAll( '.zweikampf select' ) ].map( ( f ) => f.selectedOptions[ 0 ].textContent ).join( ' und ' ) );
	melde( ! ohne && blieb && ( await wer() ).split( '|' )[ 0 ] === ziel && titel.startsWith( `${ namen } im Vergleich` ), `${ s }: Mit der Tastatur lädt erst der Knopf, beide Namen stehen im Titel (${ titel })` );
	await p.close();
}
// Bild zum Teilen: Karte in 1080 mal 1350, Link kopieren, Fenster schließen und Fokus zurück. Mit Teilen-Menü geht die Datei dorthin.
for ( const [ s, tun ] of [
	...liste( 'GEBURT' ).map( ( s ) => [ s, async ( p ) => { await p.fill( '#g-tag', '29' ); await p.fill( '#g-monat', '4' ); await p.fill( '#g-jahr', '1978' ); await p.click( '.geburt__form .knopf' ); await p.waitForSelector( '.geburt__ergebnis:not([hidden])' ); await p.click( '[data-teilen]' ); } ] ),
	...liste( 'ARCHIV' ).map( ( s ) => [ s, async ( p ) => { await p.locator( '[data-e="5:0"]' ).click(); await p.click( '[data-bild]:not([hidden])' ); } ] ),
	...liste( 'RAETSEL' ).map( ( s ) => [ s, async ( p ) => { const l = await p.evaluate( () => JSON.parse( document.querySelector( '[data-raetsel]' ).dataset.raetsel ).loesung ); await p.evaluate( ( j ) => { const i = document.querySelector( '#r-jahr' ); i.value = j; i.dispatchEvent( new Event( 'input', { bubbles: true } ) ); }, l ); await p.click( '.raetsel__tipp .knopf' ); await p.click( '.raetsel__innen [data-teilen]' ); } ] ),
	...liste( 'RAETSEL' ).flatMap( ( s ) => [ '#gesicht', '#torjaeger' ].map( ( o ) => [ s + o, async ( p ) => {
		const ort = await p.$( o ) ? o : '#torjaeger', l = await p.evaluate( ( x ) => JSON.parse( document.querySelector( x ).dataset.werwars ).loesung, ort );
		await p.click( `${ ort } [data-wer="${ l }"]` ); await p.click( `${ ort } [data-teilen]` );
	} ] ) ),
	...liste( 'TIPP' ).map( ( s ) => [ s, async ( p ) => { await p.locator( '[data-um="1"]' ).first().click(); await p.click( '[data-abgabe] button' ); await p.click( '[data-teilen]' ); } ] ),
	...liste( 'ZEITEN' ).map( ( s ) => [ s, async ( p ) => { await p.locator( '.zeiten__raster a[href*="1976-77"]' ).click(); await p.click( '[data-bild]:not([hidden])' ); } ] ),
	...liste( 'RECHNER' ).map( ( s ) => [ s, async ( p ) => { await p.locator( '[data-heim]' ).first().click(); await p.click( '[data-teilen]' ); } ] ),
	...liste( 'ZWEI' ).map( ( s ) => [ s, async ( p ) => { await p.click( '[data-bild]:not([hidden])' ); } ] ),
	...liste( 'SCHAL' ).map( ( s ) => [ s, async ( p ) => { await p.click( '.strick [data-bild]' ); } ] ),
	...liste( 'HEIM' ).map( ( s ) => [ s, async ( p ) => { await p.selectOption( '#h-gegner', 'Bayern' ); await p.click( '.daheim [data-bild]' ); } ] ),
	...liste( 'CHANCE' ).map( ( s ) => [ s, async ( p ) => { await p.click( '.chance__knoepfe [data-schritt="1"]' ); await p.click( '.chance [data-bild]' ); } ] ),
	...liste( 'DABEI' ).map( ( s ) => [ s, ( p ) => p.click( '[data-spielbild]' ) ] ),
	...liste( 'QUIZ' ).map( ( s ) => [ s, async ( p ) => { while ( ! await p.locator( '.quiz__ende' ).isVisible() ) { await p.locator( '.frage:not([hidden]) .frage__antworten button[data-richtig]' ).click(); await p.click( '.quiz__weiter button' ); } await p.click( '.quiz__ende [data-teilen]' ); } ] ),
] ) {
	const p = await seite( { viewport: { width: 390, height: 844 } } );
	await p.addInitScript( () => {
		Object.defineProperty( navigator, 'clipboard', { value: { writeText: ( t ) => { window.kopiert = t; return Promise.resolve(); } }, configurable: true } );
		Object.defineProperty( navigator, 'canShare', { value: () => true, configurable: true } );
		Object.defineProperty( navigator, 'share', { value: ( d ) => { window.geteilt = d.files[ 0 ].type + ' ' + d.files[ 0 ].name; return Promise.resolve(); }, configurable: true } );
		const m = window.matchMedia.bind( window );
		window.matchMedia = ( q ) => q === '(pointer:coarse)' ? { matches: true } : m( q );
	} );
	await p.goto( BASIS + s, { waitUntil: 'load' } );
	await tun( p );
	await p.waitForSelector( 'dialog.bildkarte[open]' );
	await p.waitForFunction( () => document.querySelector( '.bildkarte img' ).complete );
	const b = await p.evaluate( () => { const i = document.querySelector( '.bildkarte img' ), r = document.querySelector( '.bildkarte' ).getBoundingClientRect(); return { groesse: `${ i.naturalWidth }x${ i.naturalHeight }`, alt: i.alt, passt: r.top >= 0 && r.bottom <= innerHeight && r.left >= 0 && r.right <= innerWidth }; } );
	melde( b.groesse === '1080x1350' && b.alt.length > 20 && b.passt, `${ s }: Bild zum Teilen (${ b.groesse }, ${ b.alt.slice( 0, 60 ) } …)` );
	await p.click( '[data-link]' );
	await p.click( '[data-los]' );
	const t = await p.evaluate( () => [ window.kopiert || '', window.geteilt || '' ] );
	melde( /https?:/.test( t[ 0 ] ) && t[ 1 ].startsWith( 'image/png' ) && t[ 1 ].endsWith( '.png' ), `${ s }: Bild und Link lassen sich weitergeben (${ t[ 1 ] })` );
	await p.click( '[data-zu]' );
	melde( await p.evaluate( () => ! document.querySelector( '.bildkarte' ).open && document.activeElement.matches( '[data-teilen], [data-bild], [data-spielbild]' ) ), `${ s }: Fenster zu, Fokus wieder auf dem Knopf` );
	await p.close();
}
// Teilen: Ohne Teilen-Menü kommt der Link in die Zwischenablage.
for ( const s of liste( 'BEITRAG' ).slice( 0, 1 ) ) {
	const p = await seite( { viewport: { width: 390, height: 844 } } );
	await p.addInitScript( () => { Object.defineProperty( navigator, 'share', { value: undefined, configurable: true } ); Object.defineProperty( navigator, 'clipboard', { value: { writeText: ( t ) => { window.kopiert = t; return Promise.resolve(); } }, configurable: true } ); } );
	await p.goto( BASIS + s, { waitUntil: 'load' } );
	await p.locator( '.teilen button' ).click();
	const r = await p.evaluate( () => [ window.kopiert, document.querySelector( '.teilen span' ).textContent ] );
	melde( ( r[ 0 ] || '' ).startsWith( 'http' ) && r[ 1 ] === 'Link kopiert.', `${ s }: Teilen kopiert den Link (${ r.join( ', ' ) })` );
	await p.close();
}
// Fotoalbum: groß, weiter mit Taste und Knopf, zu mit Knopf und mit der Zurück-Taste. Danach ist der Fokus auf dem Foto, das zuletzt groß war.
for ( const s of liste( 'ALBUM' ) ) for ( const [ width, height ] of [ [ 390, 844 ], [ 1366, 768 ] ] ) {
	const p = await seite( { viewport: { width, height } } );
	await p.goto( BASIS + s, { waitUntil: 'load' } );
	const lage = () => p.evaluate( () => { const f = document.querySelector( '.gross' ), i = f.querySelector( 'img' ), r = i.getBoundingClientRect(), n = [ ...document.querySelectorAll( '.album__fotos li' ) ].findIndex( ( l ) => '#' + l.id === location.hash ); return { auf: f.open, nr: n, bild: i.naturalWidth > 0 && i.src === document.querySelectorAll( '.album__fotos figure > a' )[ n ]?.href, text: f.querySelector( '.gross__was' ).textContent.length > 20 && f.querySelector( '.gross__ort a' ).textContent.length > 2, passt: r.top >= 0 && r.bottom <= innerHeight + 1 && r.left >= 0 && r.right <= innerWidth + 1 && f.scrollWidth <= innerWidth, fokus: document.activeElement.closest( '.album__fotos li' ) ? [ ...document.querySelectorAll( '.album__fotos li' ) ].indexOf( document.activeElement.closest( 'li' ) ) : -1 }; } );
	const geladen = () => p.waitForFunction( () => document.querySelector( '.gross img' ).complete && document.querySelector( '.gross img' ).naturalWidth );
	await p.locator( '.album__fotos figure > a' ).nth( 1 ).click();
	await geladen();
	const a = await lage();
	await p.keyboard.press( 'ArrowRight' );
	await geladen();
	const c = await lage();
	await p.click( '.gross__was' );
	await p.keyboard.press( 'ArrowRight' );
	await p.click( '.gross [data-weg="-1"]' );
	await p.click( '.gross [data-weg="-1"]' );
	await geladen();
	const d = await lage();
	melde( a.auf && a.nr === 1 && c.nr === 2 && d.nr === 1 && [ a, c, d ].every( ( x ) => x.bild && x.text && x.passt ), `${ s } ${ width }: Foto wird groß, weiter und zurück mit Taste und Knopf` + ( a.nr === 1 && c.nr === 2 && d.nr === 1 ? '' : JSON.stringify( [ a, c, d ] ) ) );
	const sagt = await p.evaluate( () => { const f = document.querySelector( '.gross' ), t = f.getAttribute( 'aria-describedby' ).split( ' ' ).map( ( x ) => document.getElementById( x ) ); return [ f.querySelector( '[role="status"]' ).textContent, t.every( Boolean ) ? t[ 0 ].textContent + '. ' + t[ 1 ].alt + ' ' + t[ 2 ].textContent : '' ]; } );
	melde( sagt[ 0 ].startsWith( '2 von ' ) && sagt[ 0 ] === sagt[ 1 ], `${ s } ${ width }: Beim Blättern werden Stelle, Bild und Text angesagt` + ( sagt[ 0 ] === sagt[ 1 ] ? '' : JSON.stringify( sagt ) ) );
	// Von einem Foto, das an einem Spieltag entstand, führt ein Link zum Spiel, und dort steht das Foto wieder.
	const spiele = await p.evaluate( async () => { const f = document.querySelector( '.gross' ), aus = []; for ( const a of document.querySelectorAll( '.album__fotos figure > a' ) ) { f.close(); for ( let i = 0; i < 40 && ( location.hash || ! i ); i++ ) await new Promise( ( r ) => setTimeout( r, 60 ) ); a.click(); const l = f.querySelector( '.gross__spiel' ), da = l.checkVisibility(); if ( da !== !! a.dataset.spiel || da && l.firstElementChild.href !== a.dataset.spiel ) { aus.push( a.href ); } } return aus; } );
	const eins = await p.evaluate( async () => { const a = document.querySelector( '[data-spiel]' ); return a ? ( await ( await fetch( a.dataset.spiel ) ).text() ).includes( a.querySelector( 'img' ).src.split( '/' ).pop().replace( /(-\d+x\d+)?\.\w+$/, '' ) ) : true; } );
	melde( ! spiele.length && eins, `${ s } ${ width }: Vom Foto geht es zum Spiel an diesem Tag` + spiele.join( ', ' ) );
	await p.keyboard.press( 'Escape' );
	await p.waitForFunction( () => ! location.hash );
	await p.locator( '.album__fotos figure > a' ).nth( 1 ).click();
	if ( width < 400 ) {
		// So groß ist das Fenster am Computer bei vierfacher Vergrößerung.
		await p.keyboard.press( 'Escape' );
		await p.waitForFunction( () => ! location.hash );
		await p.setViewportSize( { width: 320, height: 256 } );
		await p.locator( '.album__fotos figure > a' ).nth( 1 ).press( 'Enter' );
		await p.waitForTimeout( 300 );
		const eng = await p.evaluate( () => { const f = document.querySelector( '.gross' ), r = ( q ) => f.querySelector( q ).getBoundingClientRect(), i = r( 'img' ), k = r( '[data-weg="1"]' ); return { bild: Math.round( i.width ) + 'x' + Math.round( i.height ), quer: f.scrollWidth, knopf: k.top >= 0 && k.bottom <= innerHeight && k.right <= innerWidth, rollt: f.scrollHeight > f.clientHeight, oben: f.scrollTop }; } );
		melde( eng.bild === '320x154' && eng.quer <= 320 && eng.knopf && eng.rollt && 0 === eng.oben, `${ s }: Stark vergrößert bleibt das Foto groß, der Rest rollt (${ Object.values( eng ).join( ', ' ) })` );
		const verdeckt = [];
		for ( let i = 0; i < 8; i++ ) {
			await p.keyboard.press( 'Tab' );
			const unten = () => { const a = document.activeElement; return a.matches( '.gross__text a' ) && a.getBoundingClientRect().bottom > document.querySelector( '.gross__knoepfe' ).getBoundingClientRect().top ? a.textContent : ''; };
			// Safari rollt erst nach dem Fokus, auf einem vollen Rechner kommt die Messung sonst zu früh.
			await p.waitForFunction( '!(' + unten + ')()', null, { timeout: 1500 } ).catch( () => {} );
			verdeckt.push( await p.evaluate( unten ) );
		}
		melde( ! verdeckt.some( Boolean ), `${ s }: Stark vergrößert verdecken die Knöpfe keinen Link mit Fokus` + verdeckt.filter( Boolean ).map( ( x ) => ` (${ x })` ).join( '' ) );
		await p.setViewportSize( { width, height } );
	}
	await p.keyboard.press( 'ArrowRight' );
	await p.click( '.gross [data-zu]' );
	await p.waitForFunction( () => ! location.hash );
	const e = await lage();
	await p.locator( '.album__fotos figure > a' ).first().click();
	await p.waitForFunction( () => location.hash );
	await p.goBack();
	await p.waitForFunction( () => ! document.querySelector( '.gross' ).open );
	const g = await lage();
	melde( ! e.auf && e.fokus === 2 && ! g.auf && g.fokus === 0 && ! new URL( p.url() ).hash, `${ s } ${ width }: Schließen und die Zurück-Taste führen zum Foto zurück` + ( e.fokus === 2 ? '' : JSON.stringify( [ e, g ] ) ) );
	// Vom ersten Foto rückwärts zum letzten, ganz unten auf der Seite: Nach dem Schließen ist es zu sehen.
	await p.evaluate( () => scrollTo( 0, 0 ) );
	await p.locator( '.album__fotos figure > a' ).first().click();
	await p.keyboard.press( 'ArrowLeft' );
	await p.keyboard.press( 'Escape' );
	await p.waitForFunction( () => ! location.hash );
	const da = await p.waitForFunction( () => { const a = document.activeElement, r = a.getBoundingClientRect(); return a.matches( '.album__fotos li a' ) && a === [ ...document.querySelectorAll( '.album__fotos figure > a' ) ].pop() && r.bottom > 80 && r.top < innerHeight - 80; }, null, { timeout: 3000 } ).then( () => true, () => false );
	await p.waitForTimeout( 300 );
	melde( da && await p.evaluate( () => { const r = document.activeElement.getBoundingClientRect(); return r.bottom > 80 && r.top < innerHeight - 80 && history.scrollRestoration === 'auto'; } ), `${ s } ${ width }: Nach dem Blättern rollt die Seite zum gezeigten Foto` );
	const ziel = await p.locator( '.album__fotos li' ).nth( 2 ).getAttribute( 'id' );
	await p.goto( 'about:blank' );
	await p.goto( BASIS + s + '#' + ziel, { waitUntil: 'load' } );
	await geladen();
	const h = await lage();
	const knopf = await p.waitForFunction( () => 'Weiter' === document.activeElement.textContent, null, { timeout: 5000 } ).then( () => 'Weiter', () => '' );
	await p.keyboard.press( 'Escape' );
	await p.waitForFunction( () => ! location.hash );
	melde( h.auf && h.nr === 2 && 'Weiter' === knopf && ! ( await lage() ).auf, `${ s } ${ width }: Ein Link auf ein Foto öffnet es gleich` );
	await p.close();
}
// Stadionheft: blättern, sparsam, drucken. Der Druckbogen ist genau ein Blatt A4, jede Seite liegt richtig herum und nichts ragt heraus.
for ( const s of liste( 'HEFT' ) ) for ( const [ width, height ] of [ [ 390, 844 ], [ 1366, 768 ] ] ) {
	const p = await seite( { viewport: { width, height } } );
	await p.addInitScript( () => { window.print = () => { window.gedruckt = ( window.gedruckt || 0 ) + 1; }; } );
	await p.goto( BASIS + s, { waitUntil: 'load' } );
	const [ zurueck, weiter ] = [ p.locator( '.heft [data-weg="-1"]' ), p.locator( '.heft [data-weg="1"]' ) ];
	const anfang = [ await zurueck.isDisabled(), await weiter.isDisabled() ];
	let n = 0;
	while ( n < 9 && ! await weiter.isDisabled() ) {
		await weiter.click();
		await p.waitForTimeout( 700 );
		n++;
	}
	const ende = await p.evaluate( () => { const r = document.querySelector( '.heft__platz.ist-8' ).getBoundingClientRect(); return r.right <= innerWidth && r.left >= 0; } );
	melde( await p.evaluate( () => document.activeElement.dataset.weg === '1' ), `${ s } ${ width }: Auf der letzten Seite bleibt der Fokus auf „Weiter“` );
	melde( anfang[ 0 ] && ! anfang[ 1 ] && ende && ! await zurueck.isDisabled() && n <= ( width < 640 ? 7 : 4 ), `${ s } ${ width }: Mit „Weiter“ kommt man bis zur letzten Seite (${ n }-mal)` );
	const farbe = () => p.evaluate( () => getComputedStyle( document.querySelector( '.heft__seite--titel' ) ).backgroundColor );
	const bunt = await farbe();
	await p.click( '.heft__sparen label' );
	const weiss = await farbe();
	await p.click( '.heft__sparen label' );
	await p.click( '[data-drucken]' );
	melde( bunt === 'rgb(0, 128, 60)' && weiss === 'rgb(255, 255, 255)' && await farbe() === bunt && 1 === await p.evaluate( () => window.gedruckt ), `${ s } ${ width }: Sparsam wird der Grund weiß, der Knopf druckt` );
	await p.emulateMedia( { media: 'print' } );
	await p.setViewportSize( { width: 794, height: 1123 } );
	// Der längste Satz, den die Rechnung schreiben kann: Dann braucht er drei Zeilen statt zwei.
	await p.evaluate( () => document.querySelectorAll( '.heft__seite--chancen > .heft__satz b' ).forEach( ( e ) => { e.textContent = 'über 99'; } ) );
	const bogen = await p.evaluate( () => [ ...document.querySelectorAll( '.heft__seite' ) ].map( ( e ) => { const r = e.getBoundingClientRect(), h = e.querySelector( 'h2' ).getBoundingClientRect(); return { ort: Math.round( ( r.top + r.height / 2 ) / 280.6 - .5 ) + ( r.left + r.width / 2 > 397 ? 'r' : 'l' ), quer: r.width > r.height, mitte: Math.abs( ( h.left + h.width / 2 ) - 397 ) < 200, ueber: Math.max( e.scrollHeight - e.clientHeight, e.scrollWidth - e.clientWidth ) }; } ) );
	const rest = await p.evaluate( () => document.documentElement.scrollHeight );
	melde( bogen.map( ( x ) => x.ort ).join( ' ' ) === '3l 3r 2r 1r 0r 0l 1l 2l' && bogen.every( ( x ) => x.quer && x.mitte && x.ueber < 4 ) && rest <= 1124, `${ s }: Der Druckbogen ist ein Blatt, alle acht Seiten liegen richtig und passen` + ( bogen.every( ( x ) => x.ueber < 4 ) && rest <= 1124 ? '' : JSON.stringify( [ rest, bogen ] ) ) );
	if ( art === 'chromium' && width > 999 ) {
		const pdf = ( await p.pdf( { preferCSSPageSize: true, printBackground: true } ) ).toString( 'latin1' );
		melde( ( pdf.match( /\/Type\s*\/Page\b/g ) || [] ).length === 1 && /MediaBox\s*\[\s*0 0 59[45][.\d]* 84[12]/.test( pdf ), `${ s }: Als PDF ist es genau eine Seite A4 hochkant` );
	}
	await p.close();
}
await b.close();
console.log( fehler ? fehler + ' Fehler' : art + ': alles in Ordnung' );
process.exit( fehler ? 1 : 0 );
