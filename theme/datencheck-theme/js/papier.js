/* Seite „Auf dem Papier“: zwei Plätze wählen und sehen, wie solche Spiele ausgingen. Die Wahl steht nur in der Adresse, gespeichert wird nichts. */
( () => {
	const kopf = document.querySelector( '[data-papier]' ), main = kopf?.parentElement;
	if ( ! kopf ) return;
	const d = JSON.parse( kopf.querySelector( 'script' ).textContent ), $ = ( s ) => kopf.querySelector( s );
	const feld = $( '.papier__feld' ), wahl = { wir: $( '[data-platz="wir"]' ), die: $( '[data-platz="die"]' ) }, liste = $( '[data-zeigt="l"]' ), mehr = $( '[data-mehr]' ), status = $( '[role="status"]' );
	const MONATE = [ 'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember' ];
	const WORT = [ 'null', 'eins', 'zwei', 'drei', 'vier', 'fünf', 'sechs', 'sieben', 'acht', 'neun', 'zehn', 'elf', 'zwölf' ];
	const PLATZ = [ '', 'Erster', 'Zweiter', 'Dritter', 'Vierter', 'Fünfter', 'Sechster', 'Siebter', 'Achter', 'Neunter', 'Zehnter', 'Elfter', 'Zwölfter', 'Dreizehnter', 'Vierzehnter', 'Fünfzehnter', 'Sechzehnter', 'Siebzehnter', 'Achtzehnter' ];
	let [ wir, die ] = d.start, alle = false, merker = 0;

	/* Je Spiel sechs Zahlen hintereinander: Gladbachs Platz, Platz des Gegners, Verein mal zwei und 1 zu Hause, Tore, Gegentore, Tag. */
	const felder = {};
	for ( let i = 0; i < d.spiele.length; i += 6 ) {
		const [ w, g, v, t, k, tag ] = d.spiele.slice( i, i + 6 );
		( felder[ `${ w }-${ g }` ] ??= [] ).push( { heim: v % 2, verein: d.vereine[ v >> 1 ], t, k, tag } );
	}
	const spiele = ( w = wir, g = die ) => felder[ `${ w }-${ g }` ] ?? [];
	const bilanz = ( l ) => [ l.filter( ( s ) => s.t > s.k ).length, l.filter( ( s ) => s.t === s.k ).length, l.filter( ( s ) => s.t < s.k ).length ];
	const reihe = ( t ) => t.length > 1 ? `${ t.slice( 0, -1 ).join( ', ' ) } und ${ t[ t.length - 1 ] }` : t[ 0 ];
	const wort = ( n ) => WORT[ n ] ?? n, den = ( p ) => `${ PLATZ[ p ].slice( 0, -1 ) }n`;
	const teile = ( b ) => b.map( ( z, i ) => z === 1 ? [ 'ein Sieg', 'ein Remis', 'eine Niederlage' ][ i ] : z && `${ wort( z ) } ${ [ 'Siege', 'Remis', 'Niederlagen' ][ i ] }` ).filter( Boolean );
	/* Genau wie dct_papier_satz() in inc/papier.php. */
	const satz = () => {
		const n = spiele().length;
		if ( ! n ) return wir === die ? `Beide auf Platz\u00a0${ wir }? Das gibt es nur, wenn Punkte und Tore gleich sind. Bisher kam es nicht vor.` : `Als ${ PLATZ[ wir ] } hat Gladbach noch nie gegen den ${ den( die ) } gespielt.`;
		return `Als ${ PLATZ[ wir ] } spielte Gladbach ${ n === 1 ? 'einmal' : n < 13 ? `${ WORT[ n ] }mal` : `${ n }-mal` } gegen den ${ den( die ) }: ${ reihe( teile( bilanz( spiele() ) ) ) }.`;
	};
	const zeile = ( s ) => {
		const li = document.createElement( 'li' ), [ gegen, bei, kurz ] = s.verein, jahr = Math.floor( s.tag / 10000 ), monat = Math.floor( s.tag / 100 ) % 100, von = monat < 7 ? jahr - 1 : jahr;
		const a = document.createElement( kurz ? 'a' : 'b' ), span = document.createElement( 'span' );
		li.className = `ist-${ s.t > s.k ? 's' : s.t < s.k ? 'n' : 'u' }`;
		if ( kurz ) a.href = `/saison/${ von }-${ String( von + 1 ).slice( 2 ) }/${ s.heim ? `gladbach-${ kurz }` : `${ kurz }-gladbach` }/`;
		a.textContent = `${ s.t }:${ s.k } ${ s.heim ? gegen : bei }`;
		span.textContent = `${ s.tag % 100 }. ${ MONATE[ monat - 1 ] } ${ jahr }`;
		li.append( a, ' ', span );
		return li;
	};
	const zeige = () => {
		const l = spiele();
		feld.style.setProperty( '--x', die );
		feld.style.setProperty( '--y', wir );
		wahl.wir.value = wir;
		wahl.die.value = die;
		$( '[data-zeigt="s"]' ).textContent = satz();
		liste.replaceChildren( ...( alle ? l : l.slice( 0, d.kurz ) ).map( zeile ) );
		$( '[data-zeigt="z"]' ).textContent = l.some( ( s ) => d.zwanzig.includes( s.tag ) ) ? '1991/92 gab es 20 Vereine. Platz 19 und 20 zählen hier als 18.' : '';
		mehr.hidden = alle || l.length <= d.kurz;
		mehr.textContent = `Alle ${ wort( l.length ) } zeigen`;
	};
	const adresse = () => `#${ wir }-${ die }`, link = () => `${ location.origin }${ location.pathname }${ location.search }${ adresse() }`;
	const sage = () => { const s = document.createElement( 'span' ); s.className = 'screen-reader-text'; s.textContent = satz(); status.replaceChildren( s ); };
	/* Erst merken und ansagen, wenn Ruhe ist: Safari lässt nur 100 Adresswechsel in zehn Sekunden zu. */
	const setze = ( w, g, sagen = true ) => {
		w = Math.max( 1, Math.min( d.plaetze, w ) );
		g = Math.max( 1, Math.min( d.plaetze, g ) );
		if ( w === wir && g === die ) return;
		[ wir, die, alle ] = [ w, g, false ];
		zeige();
		clearTimeout( merker );
		status.textContent = '';
		merker = setTimeout( () => {
			history.replaceState( { eigen: 1 }, '', adresse() );
			if ( sagen ) sage();
		}, 400 );
	};
	const ausAdresse = () => {
		const [ , w, g ] = /^#(\d{1,2})-(\d{1,2})$/.exec( location.hash ) ?? [];
		if ( ! ( w >= 1 && w <= d.plaetze && g >= 1 && g <= d.plaetze ) ) return false;
		[ wir, die, alle ] = [ +w, +g, false ];
		zeige();
		return true;
	};

	const alsBild = async () => {
		const b = bilanz( spiele() ), n = spiele().length;
		const ging = await window.dctBild?.( {
			ueber: `Gladbach auf Platz ${ wir } gegen den`, zahl: den( die ), satz: n ? reihe( teile( b ) ).replace( /^./, ( z ) => z.toUpperCase() ) : 'Das gab es noch nie', text: satz(), url: link(), datei: `gladbach-platz-${ wir }-gegen-platz-${ die }`, grafikHoehe: 620,
			alt: `Karopapier mit 18 mal 18 Feldern für jede Paarung in der Tabelle. Eingekreist ist Platz ${ wir } gegen Platz ${ die }.`,
			grafik: ( c, breit, h, f ) => {
				const k = ( h - 44 ) / 18, links = 46, oben = 44, FARBE = [ '#46c983', '#c3cdc6', '#55655c' ];
				let meist = 1;
				Object.values( felder ).forEach( ( l ) => { meist = Math.max( meist, l.length ); } );
				Object.entries( felder ).forEach( ( [ paar, l ] ) => {
					const [ w, g ] = paar.split( '-' ).map( Number ), gross = k * ( .4 + .5 * Math.sqrt( l.length / meist ) ), y = oben + ( w - .5 ) * k - gross / 2;
					let x = links + ( g - .5 ) * k - gross / 2;
					bilanz( l ).forEach( ( z, i ) => { const teil = gross * z / l.length; c.fillStyle = FARBE[ i ]; c.fillRect( x, y, teil, gross ); x += teil; } );
				} );
				c.font = '500 30px Instrument';
				[ 'Siege', 'Remis', 'Niederlagen' ].forEach( ( wort, i ) => { c.fillStyle = FARBE[ i ]; c.fillRect( breit - 196, oben + 8 + i * 48, 26, 26 ); c.fillStyle = f.WEISS; c.fillText( wort, breit - 156, oben + 32 + i * 48 ); } );
				c.fillStyle = f.MATT;
				c.fillText( 'Platz des Gegners', links + 4, 28 );
				c.save();
				c.translate( 28, oben + c.measureText( 'Platz von Gladbach' ).width + 4 );
				c.rotate( -Math.PI / 2 );
				c.fillText( 'Platz von Gladbach', 0, 0 );
				c.restore();
				c.strokeStyle = f.WEISS;
				c.lineWidth = 7;
				c.beginPath();
				c.ellipse( links + ( die - .5 ) * k, oben + ( wir - .5 ) * k, k * .95, k * .85, -.3, 0, 7 );
				c.stroke();
			},
		} );
		if ( ! ging ) status.textContent = 'Das Bild ließ sich in deinem Browser nicht erstellen. Der Link funktioniert.';
	};

	wahl.wir.addEventListener( 'change', () => setze( +wahl.wir.value, die, false ) );
	wahl.die.addEventListener( 'change', () => setze( wir, +wahl.die.value, false ) );
	/* Oben und links stehen die Zahlen, das Bild ist 19 mal 19 Kästchen groß. */
	const hierher = ( e ) => { const r = feld.getBoundingClientRect(); setze( Math.floor( ( e.clientY - r.top ) / r.height * 19 ) || wir, Math.floor( ( e.clientX - r.left ) / r.width * 19 ) || die ); };
	let davor = [ wir, die ];
	feld.addEventListener( 'pointerdown', ( e ) => { if ( e.button ) return; davor = [ wir, die ]; feld.setPointerCapture?.( e.pointerId ); hierher( e ); } );
	// Übernimmt der Browser den Finger zum Scrollen, gilt wieder die alte Paarung.
	feld.addEventListener( 'pointercancel', () => setze( ...davor, false ) );
	// Am Handy steht die Antwort unter dem Karopapier. Liegt sie außerhalb des Bildes, rückt sie herein.
	feld.addEventListener( 'pointerup', () => { const u = $( '[data-zeigt="s"]' ).getBoundingClientRect(); if ( u.bottom > innerHeight ) scrollBy( { top: u.bottom - innerHeight + 24, behavior: matchMedia( '(prefers-reduced-motion: reduce)' ).matches ? 'auto' : 'smooth' } ); } );
	feld.addEventListener( 'pointermove', ( e ) => { if ( feld.hasPointerCapture?.( e.pointerId ) ) hierher( e ); } );
	kopf.addEventListener( 'click', ( e ) => {
		const k = e.target.closest( 'button' );
		if ( ! k ) return;
		if ( 'mehr' in k.dataset ) { alle = true; zeige(); liste.children[ d.kurz ]?.querySelector( 'a' )?.focus(); }
		else if ( 'link' in k.dataset ) ( navigator.clipboard?.writeText( link() ) ?? Promise.reject() ).then( () => { status.textContent = 'Der Link ist kopiert.'; }, () => { status.textContent = link(); } );
		else if ( 'bild' in k.dataset ) alsBild();
	} );
	addEventListener( 'hashchange', () => { clearTimeout( merker ); if ( ausAdresse() ) sage(); } );

	const da = ausAdresse();
	if ( ! da ) zeige();
	main.classList.add( 'ist-bereit' );
	// Wer mit einer Paarung in der Adresse kommt, landet am Handy gleich bei ihr. Am Rechner steht sie schon neben dem Karopapier.
	const zettel = $( '.papier__zettel' );
	if ( da && performance.getEntriesByType?.( 'navigation' )[ 0 ]?.type !== 'reload' && ! scrollY && zettel.getBoundingClientRect().top > innerHeight ) zettel.scrollIntoView( { block: 'start' } );
} )();
