// Prüft jede Seite in vielen Bildschirmgrößen: node geraete.mjs [chromium|webkit|firefox] [Seiten…]
// Umgebung: BASIS (Adresse), KEKS ("name=wert") und PROXY für geschützte Seiten, BREITEN ("390x844 …"), PLAYWRIGHT (Pfad zum Modul), CHROME (Programm), BILDER (Ordner für Aufnahmen)
import { createRequire } from 'node:module';
import fs from 'node:fs';
const laden = createRequire( import.meta.url );
const pw = laden( process.env.PLAYWRIGHT || 'playwright' );
const [ , , art = 'chromium', ...eigene ] = process.argv;
const BASIS = process.env.BASIS || 'http://127.0.0.1:8099';
const SEITEN = eigene.length ? eigene : ( process.env.SEITEN || '/' ).split( ' ' );
// Was eine einzelne Umgebung falsch macht und auf echten Geräten nicht vorkommt, lässt sich hier ausnehmen.
const DULDEN = process.env.DULDEN ? new RegExp( process.env.DULDEN ) : null;
const GROESSEN = ( process.env.BREITEN || '320x568 360x740 375x667 390x844 412x915 430x932 568x320 667x375 740x360 844x390 768x1024 820x1180 1024x768 1180x820 1280x720 1366x768 1440x900 1920x1080 2560x1440' ).split( ' ' ).map( x => x.split( 'x' ).map( Number ) );
const BILDER = process.env.BILDER || '';
if ( BILDER ) fs.mkdirSync( BILDER, { recursive: true } );

// TEIL=2/3 prüft nur jedes dritte Paar, damit sich die Arbeit auf mehrere Rechner verteilen lässt.
const [ teil, teile ] = ( process.env.TEIL || '1/1' ).split( '/' ).map( Number );
const jobs = SEITEN.flatMap( s => GROESSEN.map( g => [ s, g ] ) ).filter( ( _, i ) => i % teile === teil - 1 );
let fehler = 0, geprueft = 0;

const pruefe = async () => {
	const W = document.documentElement.clientWidth, o = [];
	if ( document.documentElement.scrollWidth > W + 1 ) o.push( 'Seite ist breiter als der Bildschirm: ' + document.documentElement.scrollWidth + ' statt ' + W );
	// Der Fotostreifen im Album rollt am Handy mit Absicht seitwärts, das Stadionheft überall. Der Text darf trotzdem nicht überlaufen.
	// Unter 320 Pixeln, also nur mit stark vergrößerter Schrift, lassen sich breite Tabellen schieben.
	// Die Vereinsnamen über dem Vergleich im Heft ragen mit Absicht in die leere Zelle in der Mitte.
	const darf = '.wp-block-table,.strahl,.heft__vergleich thead,.screen-reader-text,.dcw-unsichtbar,.dcw-hp,.kopf__breit,.vergleich,[aria-hidden=true],svg';
	for ( const e of document.querySelectorAll( 'h1,h2,h3,p,b,span,a,button,li,td,th,img,figcaption,small,summary,input,label' ) ) {
		const r = e.getBoundingClientRect();
		if ( ! r.width || ! r.height || e.closest( darf ) || ! e.checkVisibility() || getComputedStyle( e ).clipPath === 'inset(50%)' ) continue;
		if ( ( r.right > W + 1 || r.left < -1 ) && ! ( W < 640 && e.closest( '.album__fotos' ) ) && ! e.closest( '.heft__rolle, .pokale__breit, .frueh__band, .csv__reiter ul, .csv__blatt' ) && ! ( W < 320 && e.closest( '.rolle.ist-breit' ) ) ) o.push( 'ragt heraus: ' + e.tagName + ' ' + e.textContent.trim().slice( 0, 40 ) );
		if ( e.scrollWidth > e.clientWidth + 2 && ! [ 'inline', 'contents' ].includes( getComputedStyle( e ).display ) && e.clientWidth ) o.push( 'Text läuft über: ' + e.tagName + ' ' + e.textContent.trim().slice( 0, 40 ) );
	}
	// Überschriften dürfen sich nicht mit dem nächsten Element überlappen.
	for ( const e of document.querySelectorAll( 'a,button,summary,input' ) ) {
		// Ein Kästchen lässt sich auch über seinen Text antippen, und ein Link mitten in diesem Text zählt wie einer im Absatz.
		const r = ( e.matches( '[type=checkbox],[type=radio]' ) && e.closest( 'label' ) || e ).getBoundingClientRect();
		if ( r.width && ! e.matches( '[aria-hidden="true"][tabindex="-1"]' ) && e.checkVisibility() && getComputedStyle( e ).pointerEvents !== 'none' && ( r.height < 43 || r.width < 24 ) && ! e.closest( 'p,li,figcaption,h1,h2,h3,td,tbody th,label,.im-satz,.screen-reader-text,.dcw-einwilligung,.dcw-hp,#wpadminbar,.vergleich,.spiel__fuss' ) && ! ( e.closest( '.tafel__feld' ) && ( innerWidth < 370 || r.width > 23.5 ) ) ) o.push( 'Tippfläche ' + Math.round( r.width ) + 'x' + Math.round( r.height ) + ': ' + ( e.textContent.trim() || e.ariaLabel || e.name || '' ).slice( 0, 40 ) );
	}
	for ( const b of document.images ) {
		const r = b.getBoundingClientRect();
		if ( ! r.width || ! b.complete ) continue;
		if ( ! b.naturalWidth ) o.push( 'Bild fehlt: ' + b.currentSrc );
		if ( ! b.hasAttribute( 'alt' ) ) o.push( 'Bild ohne Alternativtext: ' + b.currentSrc );
		const zoom = Math.max( r.width / b.naturalWidth, getComputedStyle( b ).objectFit === 'cover' ? r.height / b.naturalHeight : 0 );
		// Bei srcset meldet naturalWidth die Breite geteilt durch die Dichte, deshalb zählt die geladene Datei.
		if ( b.naturalWidth && zoom > 1.35 && ! b.srcset && ! /\.svg(\?|$)/.test( b.currentSrc ) ) o.push( 'Bild ' + zoom.toFixed( 2 ) + '-fach vergrößert: ' + b.currentSrc.split( '/' ).pop() );
	}
	// Kein Wort darf ohne Trennstrich mitten durch brechen. Das passiert, wenn eine Spalte zu schmal wird.
	const lauf = document.createTreeWalker( document.body, NodeFilter.SHOW_TEXT ), bereich = document.createRange();
	while ( lauf.nextNode() ) {
		const t = lauf.currentNode, e = t.parentElement, stil = getComputedStyle( e );
		if ( t.data.trim().length < 5 || e.closest( darf.replace( '.wp-block-table,', '' ) ) || e.closest( 'script,style,noscript' ) || ! e.checkVisibility() || [ stil.hyphens, stil.webkitHyphens ].includes( 'auto' ) ) continue;
		bereich.selectNodeContents( t );
		if ( bereich.getBoundingClientRect().height < parseFloat( stil.fontSize ) * 1.7 ) continue;
		for ( const w of t.data.matchAll( /[\p{L}\d]{4,}/gu ) ) {
			bereich.setStart( t, w.index );
			bereich.setEnd( t, w.index + w[ 0 ].length );
			if ( e.clientWidth === 1 || t.data[ w.index - 1 ] === '\u00ad' ) continue;
			const hoch = [ ...bereich.getClientRects() ].filter( r => r.width > 1 ).map( r => r.top );
			if ( hoch.length > 1 && Math.max( ...hoch ) - Math.min( ...hoch ) > parseFloat( stil.fontSize ) * .5 ) o.push( 'Wort zerbricht: ' + w[ 0 ] );
		}
	}
	// Eine Zahl steht immer in einer Zeile. In schmalen Balken rutschten die Ziffern sonst untereinander.
	for ( const e of document.querySelectorAll( 'b,i,em,dd,strong,td,span,small,time' ) ) {
		if ( ! /^[\d.,:%+−–-]*\d[\d.,:%+−–-]*$/.test( e.textContent.trim() ) || e.children.length || ! e.checkVisibility() || getComputedStyle( e ).clipPath === 'inset(50%)' ) continue;
		bereich.selectNodeContents( e );
		const hoch = [ ...bereich.getClientRects() ].filter( r => r.width > 1 ).map( r => r.top );
		if ( hoch.length > 1 && Math.max( ...hoch ) - Math.min( ...hoch ) > 3 ) o.push( 'Zahl bricht um: ' + e.textContent.trim() + ' in ' + ( e.closest( '[class]' )?.className || '' ) );
	}
	// Text darf nie auf anderem Text liegen. Nur die Rückennummer steht mit Absicht hinter dem Namen. In der Fußzeile lief der Name auf einem quer gehaltenen iPad schon einmal in die Spalte daneben.
	const klebt = ( e ) => { for ( ; e && e !== document.body; e = e.parentElement ) if ( [ 'fixed', 'sticky' ].includes( getComputedStyle( e ).position ) ) return true; return false; };
	const versteckt = ( e ) => { for ( ; e && e !== document.body; e = e.parentElement ) if ( getComputedStyle( e ).clipPath.startsWith( 'inset(' ) || e.clientWidth === 1 ) return true; return false; };
	const zeilen = [], nochmal = document.createTreeWalker( document.body, NodeFilter.SHOW_TEXT );
	while ( nochmal.nextNode() ) {
		const t = nochmal.currentNode, e = t.parentElement;
		if ( ! t.data.trim() || e.closest( 'script,style,noscript,option,svg,.screen-reader-text,.dcw-unsichtbar,.profi__name > [aria-hidden]' ) || ! e.checkVisibility( { opacityProperty: true, visibilityProperty: true } ) ) continue;
		bereich.selectNodeContents( t );
		const hoch = parseFloat( getComputedStyle( e ).fontSize ) * .36;
		for ( const r of bereich.getClientRects() ) if ( r.width > 3 && r.height > 3 ) zeilen.push( { e, t, l: r.left, r: r.right, o: ( r.top + r.bottom ) / 2 - hoch, u: ( r.top + r.bottom ) / 2 + hoch } );
	}
	zeilen.sort( ( a, b ) => a.o - b.o );
	zeilen.forEach( ( a, i ) => {
		for ( let j = i + 1; j < zeilen.length && zeilen[ j ].o < a.u - 3; j++ ) {
			const b = zeilen[ j ];
			if ( a.t === b.t || Math.min( a.r, b.r ) - Math.max( a.l, b.l ) < 3 || Math.min( a.u, b.u ) - b.o < 3 || klebt( a.e ) !== klebt( b.e ) || versteckt( a.e ) || versteckt( b.e ) ) continue;
			o.push( 'Text liegt auf Text: ' + a.t.data.trim().slice( 0, 30 ) + ' / ' + b.t.data.trim().slice( 0, 30 ) );
		}
	} );
	// Öffnet ein Link seinen ganzen Kasten, dann auch beim Tippen auf das Bild darin. Im Archiv lagen die Bilder schon einmal über der Linkfläche.
	for ( const e of document.querySelectorAll( 'main a[href]' ) ) {
		const f = getComputedStyle( e, '::after' );
		if ( f.content === 'none' || f.position !== 'absolute' || f.top !== '0px' || f.left !== '0px' || f.bottom !== '0px' || f.right !== '0px' || ! e.checkVisibility() ) continue;
		let kasten = e;
		while ( kasten !== document.body && getComputedStyle( kasten ).position === 'static' ) kasten = kasten.parentElement;
		const bild = kasten === document.body ? null : [ ...kasten.querySelectorAll( 'img,svg' ) ].find( ( b ) => ! b.closest( 'a' ) && b.checkVisibility() && b.getBoundingClientRect().width > 30 );
		if ( ! bild ) continue;
		bild.scrollIntoView( { block: 'center', inline: 'center', behavior: 'instant' } );
		const r = bild.getBoundingClientRect(), da = document.elementsFromPoint( r.left + r.width / 2, r.top + r.height / 2 ).find( ( x ) => ! x.closest( '.kopf' ) ); // Safari rollt ein SVG im Querformat manchmal bis unter die Kopfleiste.
		if ( r.left >= 0 && r.right <= innerWidth && da && ! e.contains( da ) && ! da.closest( 'a,button' ) ) o.push( 'Bild im Kasten öffnet den Link nicht: ' + e.textContent.trim().slice( 0, 30 ) );
	}
	// Jeder Link muss in seiner Mitte anklickbar sein. Große Zeilenkästen lagen schon einmal unsichtbar darüber.
	const ruhig = document.documentElement.style;
	ruhig.scrollBehavior = 'auto';
	// Reihen zum Wischen rasten sonst beim Messen zurück, dann läge der Link wieder außerhalb.
	for ( const e of document.querySelectorAll( 'main ul, main ol, main [tabindex]' ) ) e.style.scrollSnapType = 'none';
	for ( const e of document.querySelectorAll( 'main :is(a[href],button,summary,select), footer a[href]' ) ) {
		if ( ! e.checkVisibility( { opacityProperty: true, visibilityProperty: true } ) || e.disabled || e.closest( '[inert],.karte__feld,.screen-reader-text' ) || getComputedStyle( e ).pointerEvents === 'none' ) continue;
		let r = e.getClientRects()[ 0 ];
		if ( ! r || r.width < 2 ) continue;
		if ( r.top < 160 || r.bottom > innerHeight - 90 ) {
			e.scrollIntoView( { block: 'center', inline: 'nearest' } );
			r = e.getClientRects()[ 0 ];
		}
		let x = r.left + r.width / 2, y = r.top + r.height / 2;
		if ( x < 0 || x > W || y < 0 || y > innerHeight ) continue;
		let da = document.elementFromPoint( x, y );
		// In einer Reihe zum Wischen zählt, ob der Link nach dem Hinwischen zu treffen ist. Safari 15 maß ihn einmal halb am Rand.
		if ( da && da !== e && da.contains( e ) ) {
			// Safari 15 rückt danach noch auf das nächste Foto ein. Ohne Einrasten stimmt die gemessene Stelle.
			da.style.scrollSnapType = 'none';
			e.scrollIntoView( { block: 'center', inline: 'center' } );
			// Auf einem langsamen Rechner rollt die Reihe noch, deshalb bis zu fünfmal nachsehen.
			for ( let k = 0; k < 5 && ( ! k || ( da && da !== e && ! e.contains( da ) ) ); k++ ) {
				await new Promise( ( gut ) => setTimeout( gut, 120 * ( k + 1 ) ) );
				r = e.getClientRects()[ 0 ];
				x = r.left + r.width / 2;
				y = r.top + r.height / 2;
				da = document.elementFromPoint( x, y );
			}
			// Safari 15 nennt nach dem Rollen noch die alte Stelle des Links, trifft aber die neue. Ohne Rollen stimmt beides, und verdeckt sein darf er auch dann nicht.
			if ( da && da !== e && da.contains( e ) ) {
				da.scrollLeft = 0;
				da.style.overflow = 'visible';
				await new Promise( ( gut ) => setTimeout( gut, 120 ) );
				r = e.getClientRects()[ 0 ];
				x = r.left + r.width / 2;
				y = r.top + r.height / 2;
				if ( x > W ) continue;
				da = document.elementFromPoint( x, y );
			}
		}
		// Was am Rand klebt, deckt beim Scrollen immer etwas zu. Das zählt nicht.
		let klebt = false;
		for ( let k = da; k && ! k.contains( e ); k = k.parentElement ) klebt ||= [ 'sticky', 'fixed' ].includes( getComputedStyle( k ).position );
		if ( klebt ) continue;
		if ( da && da !== e && ! e.contains( da ) && ! ( da.closest( 'label' )?.contains( e ) ) ) o.push( 'Klick trifft nicht: ' + ( e.textContent.trim().slice( 0, 30 ) || e.className ) + ' liegt unter ' + da.tagName + '.' + ( da.getAttribute( 'class' ) || '' ) + ` bei ${ Math.round( x ) }, ${ Math.round( y ) }` );
	}
	scrollTo( 0, 0 );
	// Hinter der Fußzeile kommt nichts mehr, auch nicht mit offenen Listen. In Safari lief eine Seite schon einmal leer weiter.
	const zu = [ ...document.querySelectorAll( 'main details:not([open])' ) ], fuss = document.querySelector( '.fuss' );
	zu.forEach( ( e ) => { e.open = true; } );
	const leer = document.scrollingElement.scrollHeight - Math.max( innerHeight, fuss ? fuss.getBoundingClientRect().bottom + scrollY : Infinity );
	if ( leer > 2 ) o.push( 'Hinter der Fußzeile kommen noch ' + Math.round( leer ) + ' Pixel' );
	// Safari 18 rechnet Prozenthöhen im Raster anders: Das Foto lag dort über der eigenen Bildzeile.
	for ( const f of document.querySelectorAll( 'figure' ) ) {
		const i = f.querySelector( 'img' ), c = f.querySelector( 'figcaption' );
		if ( ! i || ! c || ! i.checkVisibility() || ! c.checkVisibility() ) continue;
		const a = i.getBoundingClientRect(), b = c.getBoundingClientRect();
		if ( a.height && b.height && a.bottom > b.top + 2 && a.top < b.bottom - 2 && a.right > b.left + 2 && a.left < b.right - 2 ) o.push( 'Foto liegt über der Bildzeile: ' + c.textContent.trim().slice( 0, 40 ) );
	}
	zu.forEach( ( e ) => { e.open = false; } );
	// Die Zahl am längsten Balken darf nicht über den Rand ragen.
	for ( const w of document.querySelectorAll( '.dcw-diagramm__wert' ) ) if ( w.checkVisibility() && w.getBoundingClientRect().right - parseFloat( getComputedStyle( w ).paddingRight ) > w.closest( '.dcw-diagramm' ).getBoundingClientRect().right + 1 ) o.push( 'Zahl am Balken abgeschnitten: ' + w.textContent.trim() );
	// Eine Leiste zum seitlichen Wischen darf sich nicht auch ein paar Pixel auf und ab bewegen, sonst bleibt der Finger beim Scrollen daran hängen.
	for ( const e of document.querySelectorAll( 'body *' ) ) {
		const ueber = e.scrollHeight - e.clientHeight;
		if ( ueber > 1 && ueber < 13 && e.clientHeight && /auto|scroll/.test( getComputedStyle( e ).overflowY ) && e.checkVisibility() ) o.push( 'Leiste wackelt ' + ueber + ' Pixel auf und ab: ' + e.tagName + '.' + e.className );
	}
	// Jedes beschnittene Foto hält sich an den Ausschnitt, der für es eingetragen ist, sonst fehlen Köpfe.
	for ( const e of document.querySelectorAll( 'img[style*="--ausschnitt"]' ) ) {
		const c = getComputedStyle( e ), soll = e.style.getPropertyValue( '--ausschnitt' ).trim();
		if ( e.offsetWidth && c.objectFit === 'cover' && c.objectPosition.replace( /\b0px\b/g, '0%' ) !== soll.replace( /(^| )0(px)?(?= |$)/g, '$10%' ) ) o.push( 'Bildausschnitt ' + soll + ' wird nicht beachtet: ' + ( e.closest( '[class]:not(img)' )?.className || '' ) );
	}
	if ( document.querySelectorAll( 'h1' ).length !== 1 ) o.push( 'Zahl der H1: ' + document.querySelectorAll( 'h1' ).length );
	return [ ...new Set( o ) ];
};

const starte = () => pw[ art ].launch( art === 'chromium' ? { executablePath: process.env.CHROME || undefined, args: [ '--no-sandbox' ], proxy: process.env.PROXY ? { server: process.env.PROXY } : undefined } : {} );
let browser = await starte();
await Promise.all( Array.from( { length: +process.env.ARBEITER || ( art === 'webkit' ? 1 : 4 ) }, async () => {
	let j;
	while ( ( j = jobs.shift() ) ) {
		const [ s, [ b, h ] ] = j, handy = Math.min( b, h ) < 700, f = new Set();
		// Stürzt der Browser selbst ab, startet er einmal neu, statt den Lauf zu beenden.
		if ( ! browser.isConnected() ) browser = await starte();
		const ctx = await browser.newContext( { viewport: { width: b, height: h }, hasTouch: handy, ...( art !== 'firefox' && handy ? { isMobile: true } : {} ), reducedMotion: 'reduce', locale: 'de-DE' } );
		if ( process.env.KEKS ) await ctx.addCookies( [ { name: process.env.KEKS.split( '=' )[ 0 ], value: process.env.KEKS.split( '=' ).slice( 1 ).join( '=' ), url: BASIS } ] );
		// Ältere Browser kennen checkVisibility noch nicht. Hier hilft sich nur die Prüfung damit, die Seite selbst bekommt nichts davon.
		await ctx.addInitScript( () => { Element.prototype.checkVisibility ??= function () { return this.getClientRects().length > 0 && getComputedStyle( this ).visibility !== 'hidden'; }; } );
		const p = await ctx.newPage();
		// Bleibt eine Seite ganz hängen, schließt sie sich nach einer Minute, und der Lauf geht weiter. Der Fund nennt den Schritt und in Chromium auch, was gerade lief.
		let wo = 'Laden', lief = '';
		const cdp = art === 'chromium' ? await ctx.newCDPSession( p ) : null;
		if ( cdp ) {
			cdp.on( 'Debugger.paused', ( e ) => { lief = e.callFrames.slice( 0, 4 ).map( ( k ) => `${ k.functionName || 'Datei' } ${ k.url.split( '/' ).pop() }:${ k.location.lineNumber + 1 }` ).join( ', ' ); } );
			await cdp.send( 'Debugger.enable' );
		}
		const wecker = setTimeout( () => {
			cdp?.send( 'Debugger.pause' ).catch( () => 0 );
			setTimeout( () => { f.add( `Seite hängt länger als eine Minute, beim Schritt „${ wo }“ ${ lief }` ); ctx.close().catch( () => 0 ); }, 1500 );
		}, 60000 );
		p.on( 'pageerror', e => f.add( 'Skriptfehler: ' + e.message ) );
		p.on( 'console', m => m.type() === 'error' && ! ( s.includes( 'gibtsnicht' ) && m.text().includes( '404' ) ) && f.add( 'Konsole: ' + m.text().slice( 0, 140 ) ) );
		p.on( 'response', r => r.status() > 399 && ! s.includes( 'gibtsnicht' ) && f.add( r.status() + ' ' + r.url() ) );
		p.on( 'request', r => ! r.url().startsWith( BASIS ) && ! /^(data|blob|about):/.test( r.url() ) && f.add( 'fremder Server: ' + r.url() ) );
		try {
			await p.goto( BASIS + s, { waitUntil: 'load', timeout: 45000 } );
			wo = 'Schriften';
			await p.evaluate( () => document.fonts.ready.then( () => 1 ) );
			wo = 'Scrollen';
			// Einmal durchscrollen, damit nachgeladene Bilder da sind.
			await p.evaluate( async () => {
				for ( let y = 0; y < document.documentElement.scrollHeight; y += innerHeight ) {
					scrollTo( 0, y );
					await new Promise( r => setTimeout( r, 40 ) );
				}
				scrollTo( 0, 0 );
				// Manche Browser antworten bei einem Bild nie. Darauf wartet die Prüfung höchstens vier Sekunden.
				await Promise.race( [ Promise.all( [ ...document.images ].map( x => x.decode().catch( () => 0 ) ) ), new Promise( r => setTimeout( r, 4000 ) ) ] );
			} );
			wo = 'Prüfen';
			( await p.evaluate( pruefe ) ).filter( x => ! DULDEN?.test( x ) ).forEach( x => f.add( x ) );
			// Kommt die Kopfleiste beim Zurückscrollen wieder, darf sie nichts verdecken, was oben mitläuft.
			wo = 'Kopfleiste';
			if ( art === 'chromium' ) ( await p.evaluate( async () => {
				const warte = ( m ) => new Promise( ( r ) => setTimeout( r, m ) ), kopf = document.querySelector( '.kopf' ), aus = [];
				const kleber = kopf ? [ ...document.querySelectorAll( 'main *' ) ].filter( ( e ) => { const c = getComputedStyle( e ); return c.position === 'sticky' && c.top !== 'auto' && e.offsetWidth && e.parentElement.offsetHeight - e.offsetHeight > 250; } ) : [];
				for ( const e of kleber.slice( 0, 2 ) ) {
					const r = e.parentElement.getBoundingClientRect();
					scrollTo( 0, r.top + scrollY + Math.min( r.height - e.offsetHeight - 50, Math.max( 300, r.height / 2 ) ) + 250 );
					await warte( 60 );
					for ( let i = 0; i < 5; i++ ) { scrollBy( 0, -50 ); await warte( 25 ); }
					await warte( 300 );
					const k = kopf.getBoundingClientRect(), x = e.getBoundingClientRect();
					// Gemeint ist nur, was gerade oben klebt. Am Ende seines Bereichs fährt es ohnehin hinaus, und was höher ist als der Platz darunter, hängt mit Absicht höher.
					const klebt = Math.abs( x.top - parseFloat( getComputedStyle( e ).top ) ) < 2 && e.offsetHeight < innerHeight - k.height;
					if ( klebt && kopf.classList.contains( 'ist-da' ) && x.top + ( parseFloat( getComputedStyle( e ).paddingTop ) || 0 ) < k.bottom - 1 && x.bottom > k.top + 5 ) aus.push( 'Kopfleiste verdeckt: ' + ( e.className || e.tagName ) + ', ' + Math.round( k.bottom - x.top ) + ' Pixel' );
				}
				scrollTo( 0, 0 );
				return aus;
			} ) ).forEach( ( x ) => f.add( x ) );
			wo = 'Menü';
			const menue = p.locator( '.menue summary' );
			if ( await menue.isVisible() ) {
				await menue.click();
				if ( await p.evaluate( () => document.documentElement.scrollWidth > document.documentElement.clientWidth + 1 ) ) f.add( 'Offenes Menü macht die Seite breiter' );
				if ( ! await p.locator( '.menue__inhalt' ).isVisible() ) f.add( 'Menü geht nicht auf' );
				if ( BILDER && s === '/' ) await p.screenshot( { path: `${ BILDER }/${ art }-menue-${ b }x${ h }.png` } );
				await menue.click();
			}
			// Firefox und Safari nehmen höchstens 32.767 Pixel Höhe auf, das Sammelalbum ist am Handy länger.
			const lang = BILDER && process.env.GANZ === '1' ? await p.evaluate( () => document.documentElement.scrollHeight ) : 0;
			if ( BILDER ) await p.screenshot( { path: `${ BILDER }/${ art }-${ s.replace( /\W+/g, '-' ).replace( /^-|-$/g, '' ) || 'start' }-${ b }x${ h }.png`, fullPage: lang > 0, ...( lang > 30000 ? { clip: { x: 0, y: 0, width: b, height: 30000 } } : {} ) } );
			// Druckregeln einer Seite dürfen die anderen nicht leeren.
			wo = 'Druck';
			await p.emulateMedia( { media: 'print' } );
			if ( await p.evaluate( () => ( document.querySelector( 'main' )?.getBoundingClientRect().height || 0 ) < 150 ) ) f.add( 'Druckt leer' );
		} catch ( e ) {
			f.add( 'Abbruch: ' + e.message.split( '\n' )[ 0 ] );
		}
		clearTimeout( wecker );
		geprueft++;
		if ( process.env.LAUT ) console.log( art, b + 'x' + h, s, 'nach', Math.round( performance.now() / 1000 ), 's' );
		if ( [ ...f ].length ) {
			fehler++;
			console.log( `${ art } ${ b }x${ h } ${ s }\n   ` + [ ...f ].slice( 0, 12 ).join( '\n   ' ) );
		}
		await ctx.close().catch( () => 0 );
	}
} ) );
await browser.close();
console.log( `${ art }: ${ geprueft } Ansichten geprüft, ${ fehler } mit Auffälligkeiten` );
process.exit( fehler ? 1 : 0 );
