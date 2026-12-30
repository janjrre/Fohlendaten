// Prüft, was sich auf den Seiten bewegt: Spielstand, Schieberegler, Kommentarformular, Menü.
// node verhalten.mjs [chromium|webkit|firefox]   Umgebung: BASIS, KEKS, PROXY, PLAYWRIGHT, CHROME, SPIELE, VERGLEICH, BEITRAG (Pfade)
import { createRequire } from 'node:module';
const pw = createRequire( import.meta.url )( process.env.PLAYWRIGHT || 'playwright' );
const art = process.argv[2] || 'chromium';
const BASIS = process.env.BASIS || 'http://127.0.0.1:8099';
const liste = ( n ) => ( process.env[ n ] || '' ).split( ' ' ).filter( Boolean );
const b = await pw[ art ].launch( art === 'chromium' ? { executablePath: process.env.CHROME || undefined, args: [ '--no-sandbox' ], proxy: process.env.PROXY ? { server: process.env.PROXY } : undefined } : {} );
// Geschützte Seiten brauchen den Keks der Vorschau.
const seite = async ( opt ) => { const p = await b.newPage( opt ); if ( process.env.KEKS ) await p.context().addCookies( [ { name: process.env.KEKS.split( '=' )[ 0 ], value: process.env.KEKS.split( '=' ).slice( 1 ).join( '=' ), url: BASIS } ] ); return p; };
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
	if ( zu ) {
		await p.click( '.kommentare__neu > summary' );
		await p.fill( '#comment', 'Ein Kommentar ohne Namen' );
		await p.goto( BASIS + '/', { waitUntil: 'load' } );
		await p.goBack( { waitUntil: 'load' } );
		await p.waitForTimeout( 400 );
		const r = await p.evaluate( () => [ document.querySelector( '.kommentare__neu' ).open, document.querySelector( '#comment' ).value ] );
		melde( ! r[1] || r[0], `${ s }: Formular bleibt offen, wenn der Text noch da ist (Text ${ r[1] ? 'da' : 'weg' })` );
	}
	await p.click( '.menue > summary' );
	melde( await p.evaluate( () => document.querySelector( '.menue' ).open ), `${ s }: Menü geht auf` );
	await p.mouse.click( 100, 760 );
	melde( ! await p.evaluate( () => document.querySelector( '.menue' ).open ), `${ s }: Klick daneben schließt es` );
	await p.click( '.menue > summary' );
	await p.keyboard.press( 'Escape' );
	melde( ! await p.evaluate( () => document.querySelector( '.menue' ).open ), `${ s }: Escape schließt es` );
	await p.close();
}
// Die Kopfzeile verschwindet beim Lesen und kommt beim Hochscrollen wieder. In den Geschichten bleibt der Platz dem Spielstand.
for ( const [ s, soll ] of [ ...liste( 'BEITRAG' ).slice( 0, 1 ).map( ( x ) => [ x, true ] ), ...liste( 'SPIELE' ).slice( 0, 1 ).map( ( x ) => [ x, false ] ) ] ) {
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
	await p.waitForTimeout( 150 );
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
await b.close();
console.log( fehler ? fehler + ' Fehler' : art + ': alles in Ordnung' );
process.exit( fehler ? 1 : 0 );
