/* Zweites Rätsel des Tages: Wer traf so? Einen von zwölf Namen antippen, nach jedem falschen gibt es einen Hinweis. Der Stand liegt nur im Browser. */
( () => {
	const feld = document.querySelector( '[data-werwars]' );
	if ( ! feld ) return;
	const r = JSON.parse( feld.dataset.werwars ), $ = ( s ) => feld.querySelector( s ), VERSUCHE = 4, ORT = 'fd-raetsel', WORT = [ 'im ersten Versuch', 'im zweiten Versuch', 'im dritten Versuch', 'im letzten Versuch' ];
	const namen = [ ...feld.querySelectorAll( '[data-wer]' ) ], hinweise = [ ...feld.querySelectorAll( '.raetsel__hinweise > div' ) ], loesung = $( '.werwars__loesung' ), ansage = $( '[data-ansage]' );
	const lesen = () => { try { return JSON.parse( localStorage.getItem( ORT ) ) || {}; } catch ( e ) { return {}; } };
	const merken = () => { try { localStorage.setItem( ORT, JSON.stringify( { ...lesen(), wer: { nr: r.nr, tipps } } ) ); } catch ( e ) {} };
	const gut = () => tipps.includes( r.loesung ), fertig = () => gut() || tipps.length >= VERSUCHE;
	let tipps = [];

	const zeige = ( fokus ) => {
		namen.forEach( ( k ) => {
			const wer = k.dataset.wer, falsch = tipps.includes( wer ) && wer !== r.loesung, richtig = fertig() && wer === r.loesung;
			k.classList.toggle( 'ist-falsch', falsch );
			k.classList.toggle( 'ist-richtig', richtig );
			/* Nicht disabled: Ein gesperrter Knopf verliert den Fokus, und die Tastatur fängt oben auf der Seite neu an. */
			if ( falsch || fertig() ) k.setAttribute( 'aria-disabled', 'true' );
			if ( falsch || richtig ) k.setAttribute( 'aria-label', `${ k.textContent }, ${ richtig ? 'richtig' : 'falsch' }` );
		} );
		hinweise.forEach( ( h, i ) => { h.hidden = fertig() || i >= tipps.length; } );
		if ( ! fertig() ) return;
		$( '[data-urteil]' ).textContent = gut() ? `Richtig ${ WORT[ tipps.length - 1 ] }` : 'Diesmal nicht. Es war';
		loesung.hidden = false;
		loesung.open = true;
		if ( fokus ) loesung.querySelector( 'h3' ).focus( { preventScroll: true } );
	};
	let zuletzt = 0;
	namen.forEach( ( k ) => k.addEventListener( 'click', () => {
		// Ein Doppeltipp soll nicht zwei Versuche kosten.
		if ( fertig() || tipps.includes( k.dataset.wer ) || Date.now() - zuletzt < 400 ) return;
		zuletzt = Date.now();
		tipps.push( k.dataset.wer );
		merken();
		zeige( true );
		const h = hinweise[ tipps.length - 1 ], ziel = fertig() ? loesung : h;
		ziel?.scrollIntoView( { block: 'nearest', behavior: matchMedia( '(prefers-reduced-motion:reduce)' ).matches ? 'auto' : 'smooth' } );
		if ( ! fertig() ) ansage.textContent = `${ k.textContent } ist falsch. ${ h ? `Hinweis: ${ h.querySelector( 'dt' ).textContent }: ${ h.querySelector( 'dd' ).textContent }. ` : '' }Noch ${ VERSUCHE - tipps.length === 1 ? 'ein Versuch' : `${ VERSUCHE - tipps.length } Versuche` }.`;
	} ) );

	$( '[data-teilen]' ).addEventListener( 'click', async () => {
		const meldung = $( '.raetsel__knoepfe [role="status"]' ), url = document.querySelector( 'link[rel="canonical"]' )?.href || location.href;
		const satz = gut() ? `Erkannt ${ WORT[ tipps.length - 1 ] }. Und du?` : 'Nicht erkannt. Schaffst du es?', text = `Welcher Gladbacher traf so? ${ satz }`;
		const saeulen = [ ...feld.querySelectorAll( '.werwars__saeulen li' ) ].map( ( e ) => [ +e.style.getPropertyValue( '--t' ), e.classList.contains( 'ist-zweite' ) ] ), hoch = Math.max( ...saeulen.map( ( s ) => s[ 0 ] ) );
		if ( await window.dctBild?.( {
			ueber: 'Ein Gladbacher Torjäger, jede Säule eine Saison', zahl: gut() ? `${ tipps.length }/${ VERSUCHE }` : '', satz, text, url, datei: 'gladbach-torjaeger-raetsel', grafikHoehe: 330,
			grafik: ( c, b, h, f ) => {
				const n = Math.max( 6, saeulen.length ), w = b / n, breit = Math.min( w * .82, 110 );
				c.textAlign = 'center';
				saeulen.forEach( ( [ t, zweite ], i ) => {
					const x = i * w, y = t / hoch * ( h - 56 );
					c.fillStyle = zweite ? f.DUMPF : f.WEISS;
					c.fillRect( x, h - Math.max( 4, y ), breit, Math.max( 4, y ) );
					if ( ! t ) return;
					c.font = `900 ${ Math.min( 44, w * .62 ) }px Sofia, sans-serif`;
					c.fillText( t, x + breit / 2, h - y - 14 );
				} );
				c.textAlign = 'left';
			},
		} ) ) return;
		if ( navigator.share ) navigator.share( { text, url } ).catch( () => {} );
		else navigator.clipboard?.writeText( `${ text } ${ url }` ).then( () => { meldung.textContent = 'Kopiert.'; }, () => { meldung.textContent = url; } );
	} );

	const { wer } = lesen();
	if ( wer?.nr === r.nr && Array.isArray( wer.tipps ) ) tipps = wer.tipps.filter( ( t, i, l ) => namen.some( ( k ) => k.dataset.wer === t ) && l.indexOf( t ) === i ).slice( 0, VERSUCHE );
	loesung.hidden = true;
	feld.classList.add( 'ist-bereit' );
	zeige( false );
} )();
