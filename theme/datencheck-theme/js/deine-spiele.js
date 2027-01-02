/* „Deine Spiele“: antippen, bei welchen Spielen man war. Gerechnet und gespeichert wird nur in diesem Browser (localStorage „fd-spiele“), und erst nach dem ersten Tipp. */
( () => {
	const main = document.querySelector( '.deine' ), d = JSON.parse( document.getElementById( 'd-daten' )?.textContent || 'null' );
	if ( ! main || ! d || ! window.dctDabei ) return;
	const $ = ( s ) => main.querySelector( s ), $$ = ( s ) => [ ...main.querySelectorAll( s ) ], POKAL = 39.5;
	const MONATE = 'Januar Februar März April Mai Juni Juli August September Oktober November Dezember'.split( ' ' ), WORT = 'null ein zwei drei vier fünf sechs sieben acht neun zehn elf zwölf'.split( ' ' );
	const zahl = ( n, k = 0 ) => n.toLocaleString( 'de-DE', { minimumFractionDigits: k, maximumFractionDigits: k } ), menge = ( n, eins, viele ) => `${ zahl( n ) }\u00a0${ n === 1 ? eins : viele }`, mal = ( n ) => ( WORT[ n ] ? `${ WORT[ n ] }mal` : `${ zahl( n ) }-\u2060mal` );
	const gross = ( t ) => t[ 0 ].toUpperCase() + t.slice( 1 ), den = ( n ) => ( { HSV: 'den HSV', 'Stuttgarter Kickers': 'die Stuttgarter Kickers', 'VfB Leipzig': 'den VfB Leipzig' }[ n ] ?? n ), heute = ( g ) => ( g === 'Meiderich' ? 'Duisburg' : g );
	const el = ( n, k, t ) => { const e = document.createElement( n ); if ( k ) e.className = k; if ( t !== undefined ) e.textContent = t; return e; };
	const ruhig = matchMedia( '(prefers-reduced-motion:reduce)' ), name = ( j ) => `${ j }/${ String( ( j + 1 ) % 100 ).padStart( 2, '0' ) }`;

	/* ---------- Spiele ---------- */
	const platz = {}, oben = {}, ohne = new Set( d.ohne );
	const spiele = d.spiele.map( ( z ) => {
		const tag = Math.abs( z[ 0 ] ), jahr = Math.floor( tag / 1e4 ) - ( tag % 1e4 < 701 ? 1 : 0 ), reihe = z[ 8 ] || 0, i = platz[ `${ jahr } ${ reihe }` ] = ( platz[ `${ jahr } ${ reihe }` ] ?? -1 ) + 1;
		return { tag, jahr, reihe, x: i + reihe * POKAL, sicher: z[ 0 ] > 0, leer: ohne.has( tag ), wo: z[ 1 ], gegner: d.gegner[ z[ 2 ] ], tore: z[ 3 ], gegen: z[ 4 ], art: d.arten[ z[ 5 ] || 0 ], ort: d.orte[ z[ 6 ] || 0 ], km: z[ 1 ] === 1 ? 0 : d.km[ z[ 6 ] || 0 ], dazu: d.dazu[ z[ 7 ] || 0 ], wie: z[ 3 ] > z[ 4 ] ? 's' : z[ 3 ] === z[ 4 ] ? 'u' : 'n' };
	} );
	const jahre = [ ...new Set( spiele.map( ( s ) => s.jahr ) ) ], am = new Map( spiele.map( ( s ) => [ s.tag, s ] ) );
	let hoch = 0;
	jahre.forEach( ( j, i ) => { if ( i && j % 10 === 0 ) hoch += .7; oben[ j ] = hoch++; } );
	const datum = ( s ) => { const t = s.tag % 100, m = Math.floor( s.tag / 100 ) % 100, j = Math.floor( s.tag / 1e4 ); return `${ s.sicher ? `${ t }.\u00a0` : '' }${ MONATE[ m - 1 ] } ${ j }`; };
	const kurz = ( s ) => { const t = s.tag % 100, m = Math.floor( s.tag / 100 ) % 100; return s.sicher ? `${ t }.${ m }.` : MONATE[ m - 1 ]; };
	const wo = ( s ) => ( s.wo === 1 ? 'zu Hause' : s.wo === 2 ? `in ${ s.ort }` : 'auswärts' );

	/* ---------- Auswahl merken: gelesen und geschrieben wird in js/dabei.js ---------- */
	const { ORT, code, lies, hole, sichere } = window.dctDabei;
	/* Was sich ohne Zutun des Fokus ändert, bekommt ein Vorleseprogramm nur auf diesem Weg mit. Beim schnellen Blättern zählt der letzte Stand. */
	const ansage = el( 'p', 'screen-reader-text' );
	ansage.setAttribute( 'role', 'status' );
	main.append( ansage );
	let gleich = 0;
	const sag = ( text ) => { clearTimeout( gleich ); ansage.textContent = ''; gleich = setTimeout( () => { ansage.textContent = text; }, 400 ); };
	const merken = () => {
		const h = $( '[data-hinweis]' ), neu = h.hidden;
		h.hidden = sichere( mein );
		if ( ! h.hidden ) h.textContent = 'Dein Browser merkt sich hier nichts. Nimm unten den Link mit, dann ist die Auswahl nicht verloren.';
		if ( neu && ! h.hidden ) sag( h.textContent );
	};
	let mein = hole(), fremd = null, geloescht = null;

	/* ---------- Feld, Zahl und Balken ---------- */
	const bilanz = ( l ) => l.reduce( ( b, s ) => { b[ s.wie ]++; b.tore += s.tore; b.gegen += s.gegen; return b; }, { s: 0, u: 0, n: 0, tore: 0, gegen: 0 } );
	const inWorten = ( b ) => [ b.s ? menge( b.s, 'Sieg', 'Siege' ) : '', b.u ? `${ b.u }\u00a0Remis` : '', b.n ? menge( b.n, 'Niederlage', 'Niederlagen' ) : '' ].filter( Boolean ).join( ', ' );
	const punkte = ( l ) => l.reduce( ( p, s ) => p + { s: 3, u: 1, n: 0 }[ s.wie ], 0 ) / l.length;
	const gruppe = $( '[data-deine]' ), beispiel = gruppe.innerHTML, satz = $( '[data-dazu]' ), beispielsatz = satz.textContent;
	const gewaehlt = () => spiele.filter( ( s ) => ( fremd || mein ).has( s.tag ) );
	const zeige = () => {
		const l = gewaehlt(), b = bilanz( l ), n = l.length;
		const pfad = { s: '', u: '', n: '' };
		l.forEach( ( s ) => { const weg = s.wie === 'u' ? 2.2 : 0; pfad[ s.wie ] += `M${ Math.round( s.x * 10 ) } ${ Math.round( oben[ s.jahr ] * 10 ) + weg }h8.6v${ 8 - 2 * weg }h-8.6z`; } );
		if ( n ) $$( '[data-deine] path' ).forEach( ( p ) => p.setAttribute( 'd', pfad[ p.getAttribute( 'class' ).slice( -1 ) ] ) ); else gruppe.innerHTML = beispiel;
		satz.textContent = n ? 'Hell sind deine Spiele. Jede Zeile ist eine Spielzeit.' : beispielsatz;
		/* Zur eigenen Auswahl stehen die Zahlen daneben als Text. Der Satz erklärt nur noch das Bild. */
		if ( n ) satz.parentNode.setAttribute( 'aria-hidden', 'true' ); else satz.parentNode.removeAttribute( 'aria-hidden' );
		$( '[data-stand]' ).hidden = ! n;
		$( '[data-zahl]' ).textContent = zahl( n );
		$( '[data-wort]' ).textContent = n === 1 ? 'Spiel' : 'Spiele';
		[ 's', 'u', 'n' ].forEach( ( k ) => { $( `.deine__balken .ist-${ k }` ).style.flexGrow = b[ k ]; $( `.deine__balken .ist-${ k }` ).hidden = ! b[ k ]; } );
		$( '[data-s]' ).textContent = menge( b.s, 'Sieg', 'Siege' );
		$( '[data-u]' ).textContent = `${ b.u } Remis`;
		$( '[data-n]' ).textContent = menge( b.n, 'Niederlage', 'Niederlagen' );
		$( '[data-summe]' ).textContent = n ? `${ menge( n, 'Spiel', 'Spiele' ) }, ${ menge( b.s, 'Sieg', 'Siege' ) }` : 'Noch kein Spiel angetippt';
		$( '[data-hin]' ).hidden = ! n;
		$( '.deine__bilanz' ).hidden = ! n;
		$( '[data-wahl]' ).hidden = $( '[data-los]' ).hidden = !! fremd;
		$( '[data-los] a' ).textContent = n ? 'Weitere Spiele auswählen' : 'Spiele auswählen';
		$( '[data-fremd]' ).hidden = ! fremd;
		$( '[data-leer]' ).hidden = $( '[data-link]' ).hidden = $( '[data-meldung]' ).hidden = !! fremd;
		if ( fremd ) {
			$( '[data-nimm]' ).textContent = mein.size ? 'Zu meinen dazunehmen' : 'Hier speichern';
			$( '[data-lass]' ).textContent = mein.size ? 'Zurück zu meinen Spielen' : 'Selbst antippen';
		}
		$( '#d-bilanz-titel' ).textContent = fremd ? 'Das gab es zu sehen' : 'Das hast du gesehen';
		if ( n ) werte( l, b );
	};

	/* ---------- Was man gesehen hat ---------- */
	const karte = ( titel, wert, text, url ) => { const li = el( 'li' ), p = el( 'p', '', url ? undefined : text ); if ( url ) { const a = el( 'a', '', text ); a.href = url; p.append( a ); } li.append( el( 'h3', '', titel ), el( 'b', '', wert ), p ); return li; };
	/* Zu jedem Spiel gibt es einen Spielzettel. Was von der Regel abweicht, etwa Wiederholungsspiele, steht in d.anders. */
	const zettel = ( s ) => {
		const g = ( s.reihe ? s.gegner : s.gegner.replace( 'Union Berlin', 'Union' ) ).toLowerCase().replace( /[äöüß]/g, ( z ) => ( { ä: 'ae', ö: 'oe', ü: 'ue', ß: 'ss' }[ z ] ) ).normalize( 'NFD' ).replace( /[\u0300-\u036f]/g, '' ).replace( /[^a-z0-9]+/g, '-' );
		const vor = ! s.reihe ? '' : /^DFB-Pokal/.test( s.art ) ? 'pokal-' : /^(Relegation|Weltpokal|Supercup)$/.test( s.art ) ? `${ s.art.toLowerCase() }-` : 'europa-';
		return d.zettel ? `${ d.zettel }${ d.anders[ s.tag ] || `${ name( s.jahr ).replace( '/', '-' ) }/${ vor }${ s.wo ? `gladbach-${ g }` : `${ g }-gladbach` }` }/` : '';
	};
	const spielsatz = ( s ) => `${ wo( s ) } gegen ${ den( s.gegner ).replace( /\. /g, '.\u00a0' ) }, ${ datum( s ) }`;
	const werte = ( l, b ) => {
		const aus = [], n = l.length, siege = l.filter( ( s ) => s.wie === 's' ), pleiten = l.filter( ( s ) => s.wie === 'n' ), weit = l.filter( ( s ) => s.km );
		aus.push( karte( 'Gladbacher Tore', zahl( b.tore ), `${ b.gegen ? `Die Gegner trafen ${ mal( b.gegen ) }.` : 'Die Gegner trafen nie.' }${ n > 1 ? ` Zusammen sind das ${ zahl( ( b.tore + b.gegen ) / n, 1 ) } Tore pro Spiel.` : '' }` ) );
		aus.push( karte( n > 1 ? 'Dein erstes Spiel' : 'Dein Spiel', `${ l[ 0 ].tore }:${ l[ 0 ].gegen }`, gross( spielsatz( l[ 0 ] ) ), zettel( l[ 0 ] ) ) );
		const weiteste = ( liste, v ) => liste.reduce( ( a, s ) => ( ! a || v * ( s.tore - s.gegen ) > v * ( a.tore - a.gegen ) || ( s.tore - s.gegen === a.tore - a.gegen && s.tore + s.gegen > a.tore + a.gegen ) ? s : a ), null );
		if ( n > 1 && siege.length ) { const s = weiteste( siege, 1 ); aus.push( karte( 'Höchster Sieg', `${ s.tore }:${ s.gegen }`, gross( spielsatz( s ) ), zettel( s ) ) ); }
		if ( n > 1 && pleiten.length ) { const s = weiteste( pleiten, -1 ); aus.push( karte( 'Höchste Niederlage', `${ s.tore }:${ s.gegen }`, gross( spielsatz( s ) ), zettel( s ) ) ); }
		const je = new Map();
		l.forEach( ( s ) => je.set( heute( s.gegner ), [ ...( je.get( heute( s.gegner ) ) || [] ), s ] ) );
		const [ oft, duelle ] = [ ...je ].sort( ( x, y ) => y[ 1 ].length - x[ 1 ].length )[ 0 ], gleich = [ ...je ].filter( ( x ) => x[ 1 ].length === duelle.length ).map( ( x ) => x[ 0 ] );
		if ( duelle.length > 1 && gleich.length === 1 ) aus.push( karte( 'Häufigster Gegner', oft, `${ gross( mal( duelle.length ) ) } gesehen: ${ inWorten( bilanz( duelle ) ) }` ) );
		/* Bei Gleichstand stehen alle da, ab fünf nur die Anzahl. */
		else if ( duelle.length > 1 ) aus.push( karte( 'Häufigste Gegner', `${ duelle.length }\u00a0Spiele`, gleich.length < 5 ? `Jeweils gegen ${ gleich.slice( 0, -1 ).map( den ).join( ', ' ) } und ${ den( gleich.at( -1 ) ) }.` : `So oft hast du ${ WORT[ gleich.length ] || gleich.length } verschiedene Gegner gesehen.` ) );
		if ( weit.length ) {
			const fern = weit.reduce( ( a, s ) => ( s.km > a.km ? s : a ) );
			aus.push( karte( 'Unterwegs', `${ zahl( 2 * weit.reduce( ( k, s ) => k + s.km, 0 ) ) }\u00a0km`, `Luftlinie hin und zurück für ${ weit.length === 1 ? `das Spiel in ${ fern.ort }` : `${ WORT[ weit.length ] || zahl( weit.length ) } Fahrten. Am weitesten war es nach ${ fern.ort }` }.` ) );
		}
		const bank = new Map();
		l.forEach( ( s ) => { const t = d.trainer.filter( ( x ) => x[ 1 ] <= s.tag ).at( -1 )?.[ 0 ]; if ( t ) bank.set( t, ( bank.get( t ) || 0 ) + 1 ); } );
		if ( bank.size > 1 ) { const t = [ ...bank ].sort( ( x, y ) => y[ 1 ] - x[ 1 ] )[ 0 ]; aus.push( karte( 'Auf der Bank', `${ bank.size } Trainer`, t[ 1 ] > 1 ? `Am häufigsten ${ t[ 0 ] }, ${ mal( t[ 1 ] ) }.` : [ ...bank.keys() ].slice( -2 ).join( ' und ' ) + ( bank.size > 2 ? ' waren die letzten.' : '' ) ) ); }
		let serie = [], jetzt = [];
		l.forEach( ( s ) => { jetzt = s.wie === 'n' ? [] : [ ...jetzt, s ]; if ( jetzt.length > serie.length ) serie = jetzt; } );
		if ( serie.length > 2 && serie.length < n ) aus.push( karte( 'Beste Serie', `${ serie.length } Spiele`, `Hintereinander nicht verloren, von ${ datum( serie[ 0 ] ).replace( /^\d+\.\u00a0/, '' ) } bis ${ datum( serie.at( -1 ) ).replace( /^\d+\.\u00a0/, '' ) }.` ) );
		$( '[data-fakten]' ).replaceChildren( ...aus );

		/* Mit dir und ohne dich: nur Spiele derselben Spielzeit, Heim mit Heim und auswärts mit auswärts. Wer nie eins verpasst hat, bekommt keinen Vergleich. */
		const topf = {};
		spiele.filter( ( s ) => ! s.reihe ).forEach( ( s ) => { const t = topf[ `${ s.jahr } ${ s.wo }` ] ||= [ [], [] ]; t[ ( fremd || mein ).has( s.tag ) ? 0 : 1 ].push( s ); } );
		const gilt = Object.values( topf ).filter( ( t ) => t[ 0 ].length && t[ 1 ].length ), da = gilt.flatMap( ( t ) => t[ 0 ] ), kasten = $( '[data-glueck]' );
		kasten.hidden = da.length < 10;
		if ( ! kasten.hidden ) {
			const mit = punkte( da ), sonst = gilt.reduce( ( p, t ) => p + punkte( t[ 1 ] ) * t[ 0 ].length, 0 ) / da.length, verpasst = gilt.reduce( ( k, t ) => k + t[ 1 ].length, 0 );
			/* Je weniger Spiele, desto größer muss der Unterschied sein: Bei zehn Spielen sagt erst mehr als ein Viertelpunkt etwas. */
			const plus = mit - sonst, genug = Math.max( .15, .9 / Math.sqrt( da.length ) );
			const zeile = ( wort, wert, art ) => { const p = el( 'p', art ), i = el( 'i' ); i.style.setProperty( '--w', `${ wert / Math.max( mit, sonst, .1 ) * 100 }%` ); p.append( el( 'span', '', wort ), i, el( 'b', '', zahl( wert, 2 ) ) ); return p; };
			kasten.replaceChildren( el( 'h3', '', fremd ? 'Punkte pro Ligaspiel' : plus > genug ? 'Du bringst Glück' : plus < -genug ? 'Ohne dich läuft es besser' : 'An dir liegt es nicht' ), zeile( fremd ? 'Dabei' : 'Mit dir', mit, 'ist-wir' ), zeile( fremd ? 'Nicht dabei' : 'Ohne dich', sonst, '' ), el( 'p', 'klein', `Punkte pro Ligaspiel, ein Sieg zählt immer drei. ${ zahl( da.length ) }\u00a0Spiele mit ${ fremd ? 'dieser Auswahl' : 'dir' } gegen ${ zahl( verpasst ) } aus denselben Spielzeiten${ fremd ? '' : ', die du verpasst hast' }, Heimspiele mit Heimspielen verglichen. Mit Glück hat das natürlich nichts\u00a0zu\u00a0tun.` ) );
		}

		const storys = l.filter( ( s ) => d.storys[ s.tag ] ), box = $( '[data-storys]' );
		box.hidden = ! storys.length;
		box.querySelector( 'ul' ).replaceChildren( ...storys.map( ( s ) => { const li = el( 'li' ), a = el( 'a', 'pfeil', `${ d.storys[ s.tag ][ 0 ] }, ${ Math.floor( s.tag / 1e4 ) }` ); a.href = d.storys[ s.tag ][ 1 ]; li.append( a ); return li; } ) );
	};

	/* ---------- Auswählen ---------- */
	const saison = $( '#d-saison' ), gegner = $( '#d-gegner' ), liste = $( '[data-liste]' ), alle = $( '[data-alle]' );
	const nach = () => $( '[name="d-nach"]:checked' ).value, ort = () => $( '[name="d-wo"]:checked' ).value;
	saison.append( ...[ ...jahre ].reverse().map( ( j ) => new Option( name( j ), j ) ) );
	const anzahl = {};
	spiele.forEach( ( s ) => { anzahl[ heute( s.gegner ) ] = ( anzahl[ heute( s.gegner ) ] || 0 ) + 1; } );
	gegner.append( ...Object.keys( anzahl ).sort( ( x, y ) => x.localeCompare( y, 'de' ) ).map( ( g ) => new Option( `${ g } (${ anzahl[ g ] })`, g ) ) );
	gegner.value = 'Köln';
	const start = () => { const l = gewaehlt(); saison.value = l.length ? l.at( -1 ).jahr : jahre.at( -1 ); };
	const passend = () => spiele.filter( ( s ) => ( nach() === 'saison' ? s.jahr === +saison.value : heute( s.gegner ) === gegner.value ) && ( ! ort() || ( ort() === 'h' ) === ( s.wo === 1 ) ) );
	const zeile = ( s ) => {
		const li = el( 'li', `ist-${ s.wie }` ), l = el( 'label' ), k = el( 'input' ), wer = el( 'span', 'deine__wer' ), daheim = s.wo > 0, jahr = nach() === 'gegner';
		k.type = 'checkbox'; k.value = s.tag; k.checked = mein.has( s.tag );
		wer.append( el( 'b', '', daheim ? `Gladbach\u00a0– ${ s.gegner }` : `${ s.gegner }\u00a0– Gladbach` ) );
		const unter = [ jahr ? datum( s ) : '', s.art, s.wo === 2 || ( s.wo === 1 && s.ort ) ? `in ${ s.ort }` : '', s.dazu, s.leer ? 'ohne\u00a0Zuschauer' : '' ].filter( Boolean ).join( ', ' );
		if ( unter ) wer.append( el( 'small', '', unter ) );
		l.append( k, ...( jahr ? [] : [ el( 'span', 'deine__tag', kurz( s ) ) ] ), wer, el( 'b', 'deine__erg', daheim ? `${ s.tore }:${ s.gegen }` : `${ s.gegen }:${ s.tore }` ) );
		li.append( l );
		return li;
	};
	const auswahl = () => `${ nach() === 'saison' ? `Saison ${ name( +saison.value ) }` : `Gegen ${ den( gegner.value ) }` }${ { h: ' zu Hause', a: ' auswärts' }[ ort() ] || '' }`, sagListe = () => sag( `${ auswahl() }: ${ menge( passend().length, 'Spiel', 'Spiele' ) }` );
	/* Alle auf einmal: Geisterspiele bleiben außen vor. Wer trotzdem drin war, tippt sie einzeln an. */
	const heimspiele = () => passend().filter( ( s ) => ( ort() === 'a' ? s.wo !== 1 : s.wo === 1 ) && ! s.leer );
	const knopf = () => {
		const h = heimspiele(), was = ort() === 'a' ? [ 'Auswärtsspiel', 'Auswärtsspiele' ] : [ 'Heimspiel', 'Heimspiele' ];
		alle.parentNode.hidden = h.length < 2;
		alle.textContent = h.every( ( s ) => mein.has( s.tag ) ) ? `${ was[ 1 ] } wieder abwählen` : `Alle ${ h.length } ${ was[ 1 ] }${ passend().some( ( s ) => s.leer ) ? ' mit Zuschauern' : '' } antippen`;
	};
	const male = () => {
		const l = passend(), j = +saison.value, i = jahre.indexOf( j ), nachSaison = nach() === 'saison';
		$$( '[data-nach]' ).forEach( ( e ) => { e.hidden = e.dataset.nach !== nach(); } );
		liste.classList.toggle( 'ist-lang', ! nachSaison );
		liste.setAttribute( 'aria-label', auswahl() );
		/* Bei einem Gegner mit vielen Spielen teilen Jahrzehnte die Liste. */
		const zehner = ( s ) => Math.floor( s.tag / 1e5 ), geteilt = ! nachSaison && l.length > 14;
		liste.replaceChildren( ...( l.length ? ( nachSaison ? l : [ ...l ].reverse() ).flatMap( ( s, k, a ) => {
			if ( ! geteilt || ( k && zehner( a[ k - 1 ] ) === zehner( s ) ) ) return zeile( s );
			const li = el( 'li', 'deine__zehner' );
			li.append( el( 'h3', '', `${ zehner( s ) }0er` ) );
			return [ li, zeile( s ) ];
		} ) : [ el( 'li', 'deine__nichts', 'Hier gibt es kein Spiel.' ) ] ) );
		knopf();
		$( '[data-weiter]' ).hidden = ! nachSaison;
		$$( '[data-schritt]' ).forEach( ( k ) => {
			const z = jahre[ i + +k.dataset.schritt ];
			if ( k.closest( '[data-weiter]' ) ) { k.hidden = z === undefined; k.textContent = z === undefined ? '' : `Saison ${ name( z ) }`; } else k.setAttribute( 'aria-disabled', String( z === undefined ) );
		} );
		/* Im Feld steht die gewählte Spielzeit weiß am Rand, die graue Zahl daneben weicht. */
		$$( '.deine__jahr--hell' ).forEach( ( e ) => e.remove() );
		if ( nachSaison ) {
			const e = el( 'span', 'deine__jahr deine__jahr--hell', String( j ) );
			e.style.top = `${ ( oben[ j ] + .4 ) / hoch * 100 }%`;
			e.setAttribute( 'aria-hidden', 'true' );
			$( '.deine__feld' ).append( e );
		}
		$$( '.deine__jahr:not(.deine__jahr--hell)' ).forEach( ( e ) => e.classList.toggle( 'ist-weg', nachSaison && Math.abs( oben[ e.dataset.jahr ] - oben[ j ] ) < 3.1 ) );
	};
	const hin = ( e ) => e.scrollIntoView( { block: 'start', behavior: ruhig.matches ? 'auto' : 'smooth' } );
	const aendere = () => { geloescht = null; $( '[data-zurueck]' ).hidden = true; merken(); zeige(); knopf(); };
	liste.addEventListener( 'change', ( e ) => { const t = +e.target.value; if ( e.target.checked ) mein.add( t ); else mein.delete( t ); aendere(); } );
	alle.addEventListener( 'click', () => {
		const h = heimspiele(), weg = h.every( ( s ) => mein.has( s.tag ) );
		h.forEach( ( s ) => ( weg ? mein.delete( s.tag ) : mein.add( s.tag ) ) );
		liste.querySelectorAll( 'input' ).forEach( ( k ) => { k.checked = mein.has( +k.value ); } );
		aendere();
	} );
	$( '.deine__filter' ).addEventListener( 'change', () => { male(); sagListe(); } );
	$$( '[data-schritt]' ).forEach( ( k ) => k.addEventListener( 'click', () => {
		const z = jahre[ jahre.indexOf( +saison.value ) + +k.dataset.schritt ], unten = k.closest( '[data-weiter]' );
		if ( z === undefined ) return;
		saison.value = z;
		male();
		if ( unten ) { hin( $( '.deine__filter' ) ); saison.focus( { preventScroll: true } ); } else sagListe();
	} ) );
	$( '.deine__feld' ).addEventListener( 'click', ( e ) => {
		if ( fremd ) return;
		const r = e.currentTarget.getBoundingClientRect(), y = ( e.clientY - r.top ) / r.height * hoch;
		saison.value = jahre.reduce( ( a, j ) => ( Math.abs( oben[ j ] + .4 - y ) < Math.abs( oben[ a ] + .4 - y ) ? j : a ) );
		$( '[name="d-nach"][value="saison"]' ).checked = true;
		male();
		hin( $( '.deine__filter' ) );
	} );

	/* ---------- Teilen und löschen ---------- */
	$( '[data-link]' ).addEventListener( 'click', () => {
		const url = `${ location.origin }${ location.pathname }#s=${ code( mein ) }`, sag = $( '[data-meldung]' );
		( navigator.clipboard?.writeText( url ) || Promise.reject() ).then( () => { sag.textContent = 'Der Link ist kopiert. Öffne ihn auf dem anderen Gerät. Wer ihn bekommt, sieht deine Auswahl.'; }, () => { sag.textContent = url; } );
	} );
	$( '[data-leer]' ).addEventListener( 'click', () => {
		geloescht = mein; mein = new Set();
		merken(); zeige(); male();
		$( '[data-zurueck]' ).hidden = false;
		$( '[data-zurueck] button' ).focus();
	} );
	$( '[data-zurueck] button' ).addEventListener( 'click', () => { mein = geloescht || mein; aendere(); male(); $( '.deine__bilanz' ).focus( { preventScroll: true } ); hin( $( '.deine__bilanz' ) ); } );
	$( '[data-bild]' ).hidden = ! window.dctBild;
	$( '[data-bild]' ).addEventListener( 'click', () => {
		const l = gewaehlt(), b = bilanz( l ), was = inWorten( b );
		window.dctBild( {
			ueber: `Mit Gladbach im Stadion seit ${ Math.floor( l[ 0 ].tag / 1e4 ) }`, zahl: zahl( l.length ), satz: was, text: `Ich war bei ${ l.length === 1 ? 'einem Spiel' : `${ zahl( l.length ) } Spielen` } von Gladbach im Stadion: ${ was }. Und du?`, datei: 'gladbach-meine-spiele', grafikHoehe: 430,
			alt: `${ menge( l.length, 'Spiel', 'Spiele' ) } mit Gladbach im Stadion: ${ was }`,
			grafik: ( c, breit, h, f ) => {
				const w = breit / 60.5, z = h / hoch, meine = fremd || mein;
				spiele.forEach( ( s ) => {
					const da = meine.has( s.tag ), weg = da && s.wie === 'u' ? z * .22 : 0;
					c.fillStyle = ! da ? '#1d2923' : { s: f.GRUEN, u: f.GRAU, n: '#667c70' }[ s.wie ];
					c.fillRect( s.x * w, oben[ s.jahr ] * z + weg, w * .86, z * .8 - 2 * weg );
				} );
			},
		} );
	} );
	const adresse = () => {
		const s = /^#s=([0-9a-z]+)$/.exec( location.hash ), neu = s && lies( s[ 1 ] );
		fremd = neu && [ ...neu ].some( ( t ) => am.has( t ) ) && code( neu ) !== code( mein ) ? neu : null;
		if ( s && ! fremd ) history.replaceState( null, '', location.pathname + location.search );
		zeige();
	};
	const zurueck = () => { fremd = null; history.replaceState( null, '', location.pathname + location.search ); start(); zeige(); male(); };
	$( '[data-nimm]' ).addEventListener( 'click', () => { mein = new Set( [ ...mein, ...fremd ] ); merken(); zurueck(); $( '[data-stand]' ).focus( { preventScroll: true } ); if ( $( '[data-hinweis]' ).hidden ) sag( 'Gespeichert' ); } );
	$( '[data-lass]' ).addEventListener( 'click', () => { zurueck(); hin( $( '[data-wahl]' ) ); saison.focus( { preventScroll: true } ); } );
	addEventListener( 'hashchange', adresse );
	addEventListener( 'storage', ( e ) => { if ( e.key === ORT || e.key === null ) { mein = hole(); zeige(); male(); } } );
	adresse();
	start();
	male();
	main.classList.add( 'ist-bereit' );
} )();
