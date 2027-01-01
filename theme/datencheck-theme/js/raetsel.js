/* Rätsel des Tages: Regler auf eine Saison stellen, tippen, nach jedem falschen Versuch gibt es einen Hinweis. Der Stand liegt nur im Browser. */
( () => {
	const feld = document.querySelector( '[data-raetsel]' );
	if ( ! feld ) return;
	const r = JSON.parse( feld.dataset.raetsel ), $ = ( s ) => feld.querySelector( s ), VERSUCHE = 4, ORT = 'fd-raetsel';
	const form = $( 'form' ), regler = $( '#r-jahr' ), wahl = $( 'output' ), liste = $( '.raetsel__versuche' ), hinweise = [ ...feld.querySelectorAll( '.raetsel__hinweise > div' ) ], loesung = $( '.raetsel__loesung' ), ansage = $( '[data-ansage]' ), schritte = [ ...feld.querySelectorAll( '[data-schritt]' ) ];
	const name = ( j ) => `${ j }/${ String( ( j + 1 ) % 100 ).padStart( 2, '0' ) }`, WORT = [ 'im ersten Versuch', 'im zweiten Versuch', 'im dritten Versuch', 'im letzten Versuch' ];
	const lesen = () => { try { return JSON.parse( localStorage.getItem( ORT ) ) || {}; } catch ( e ) { return {}; } };
	// Unter demselben Schlüssel liegen die Tipps zum Gesicht und zum Torjäger (js/werwars.js), die bleiben stehen.
	const merken = ( s ) => { const { wer, bild } = lesen(); try { localStorage.setItem( ORT, JSON.stringify( { ...s, wer, bild } ) ); } catch ( e ) {} };
	let von = r.von, bis = r.bis, tipps = [], stand = lesen();

	const frei = ( j, richtung ) => {
		const rand = Math.min( bis, Math.max( von, j ) ), suche = ( n, r1 ) => { while ( r.nie.includes( n ) ) n += r1; return n; };
		const n = suche( rand, richtung );
		return n < von || n > bis ? suche( rand, -richtung ) : n;
	};
	const zeige = () => {
		const j = +regler.value;
		wahl.textContent = name( j );
		regler.setAttribute( 'aria-valuetext', name( j ) );
		/* Am Rand nicht disabled: Ein gesperrter Knopf verliert den Fokus, und die Tastatur fängt oben auf der Seite neu an. */
		schritte.forEach( ( k ) => k.setAttribute( 'aria-disabled', String( +k.dataset.schritt < 0 ? j <= von : j >= bis ) ) );
		const anteil = ( x ) => ( x - r.von ) / ( r.bis - r.von ) * 100;
		regler.style.setProperty( '--von', anteil( von ) + '%' );
		regler.style.setProperty( '--bis', anteil( bis ) + '%' );
	};
	const stelle = ( j, richtung = 1 ) => { regler.value = frei( j, richtung ); zeige(); };
	const kaesten = () => {
		liste.hidden = ! tipps.length;
		liste.replaceChildren( ...Array.from( { length: VERSUCHE }, ( _, i ) => {
			const li = document.createElement( 'li' ), j = tipps[ i ];
			if ( j === undefined ) { li.className = 'ist-offen'; li.setAttribute( 'aria-hidden', 'true' ); return li; }
			const b = document.createElement( 'b' ), s = document.createElement( 'span' );
			li.className = j === r.loesung ? 'ist-richtig' : 'ist-falsch';
			b.textContent = name( j );
			s.textContent = j === r.loesung ? 'richtig' : j < r.loesung ? 'zu früh' : 'zu spät';
			li.append( b, s );
			return li;
		} ) );
	};
	const fertig = () => tipps.includes( r.loesung ) || tipps.length >= VERSUCHE;
	const bilanz = () => {
		const teile = [];
		if ( stand.serie > 1 ) teile.push( `${ stand.serie } Tage in Folge gelöst.` );
		if ( stand.gespielt > 1 ) teile.push( `Insgesamt ${ stand.geloest } von ${ stand.gespielt } Rätseln.` );
		return teile.join( ' ' );
	};
	const schluss = ( fokus ) => {
		const gut = tipps.includes( r.loesung ), b = $( '.raetsel__bilanz' );
		form.hidden = true;
		hinweise.forEach( ( h ) => { h.hidden = true; } );
		feld.classList.add( 'ist-fertig' );
		feld.classList.toggle( 'ist-geloest', gut );
		$( '[data-urteil]' ).textContent = gut ? `Richtig ${ WORT[ tipps.length - 1 ] }` : 'Diesmal nicht. Es war';
		loesung.hidden = false;
		loesung.open = true;
		$( '.raetsel__knoepfe' ).hidden = false;
		b.textContent = bilanz();
		b.hidden = ! b.textContent;
		if ( fokus ) loesung.querySelector( 'h2' ).focus( { preventScroll: true } );
	};
	const weiter = ( neu ) => {
		kaesten();
		if ( fertig() ) { schluss( neu ); return; }
		hinweise.forEach( ( h, i ) => { h.hidden = i >= tipps.length; } );
		// Der Regler bleibt, wo er war. Nur aus dem Bereich, der schon ausscheidet, rückt er heraus.
		stelle( tipps.length ? tipps[ tipps.length - 1 ] : Math.round( ( von + bis ) / 2 ), tipps.at( -1 ) > r.loesung ? -1 : 1 );
	};
	const tippe = ( j ) => {
		tipps.push( j );
		if ( j < r.loesung ) von = Math.max( von, j + 1 );
		if ( j > r.loesung ) bis = Math.min( bis, j - 1 );
	};

	let zuletzt = 0;
	form.addEventListener( 'submit', ( e ) => {
		e.preventDefault();
		// Ein Doppeltipp soll nicht zwei Versuche kosten.
		if ( Date.now() - zuletzt < 600 ) return;
		zuletzt = Date.now();
		const j = +regler.value;
		tippe( j );
		if ( fertig() ) {
			const gut = j === r.loesung;
			stand = { ...stand, gespielt: ( stand.gespielt || 0 ) + 1, geloest: ( stand.geloest || 0 ) + gut, serie: gut ? ( stand.zuletzt === r.nr - 1 ? stand.serie || 0 : 0 ) + 1 : 0, zuletzt: r.nr };
		}
		stand = { ...stand, nr: r.nr, tipps };
		merken( stand );
		weiter( true );
		if ( ! fertig() ) {
			const h = hinweise[ tipps.length - 1 ];
			( h || liste ).scrollIntoView( { block: 'nearest', behavior: matchMedia( '(prefers-reduced-motion:reduce)' ).matches ? 'auto' : 'smooth' } );
			ansage.textContent = `${ name( j ) } ist falsch, gesucht ist eine ${ j < r.loesung ? 'spätere' : 'frühere' } Saison. ${ h ? `Hinweis: ${ h.querySelector( 'dt' ).textContent }: ${ h.querySelector( 'dd' ).textContent }. ` : '' }Noch ${ VERSUCHE - tipps.length === 1 ? 'ein Versuch' : `${ VERSUCHE - tipps.length } Versuche` }.`;
		}
	} );
	let letzte = 0;
	regler.addEventListener( 'input', () => { zuletzt = 0; const j = +regler.value; stelle( j, j < letzte ? -1 : 1 ); letzte = +regler.value; } );
	schritte.forEach( ( k ) => k.addEventListener( 'click', () => { const d = +k.dataset.schritt; stelle( +regler.value + d, d ); } ) );

	$( '[data-teilen]' ).addEventListener( 'click', async () => {
		const gut = tipps.includes( r.loesung ), meldung = $( '.raetsel__knoepfe [role="status"]' ), url = document.querySelector( 'link[rel="canonical"]' )?.href || location.href;
		const satz = gut ? `Erkannt ${ WORT[ tipps.length - 1 ] }. Und du?` : 'Nicht erkannt. Schaffst du es?', text = `${ document.querySelector( 'h1' ).textContent } ${ satz }`;
		const d = $( '.raetsel__linie path:last-child' ).getAttribute( 'd' ), [ , , n, v ] = $( '.raetsel__linie svg' ).getAttribute( 'viewBox' ).split( ' ' ).map( Number );
		if ( await window.dctBild?.( {
			ueber: 'Eine Gladbacher Saison, vom ersten bis zum letzten Spiel', zahl: gut ? `${ tipps.length }/${ VERSUCHE }` : '', satz, text, url, datei: 'gladbach-raetsel', grafikHoehe: 330,
			grafik: ( c, b, h, f ) => {
				c.strokeStyle = f.DUMPF; c.lineWidth = 2;
				[ .5, v - .5 ].forEach( ( y ) => { c.beginPath(); c.moveTo( 0, y * h / v ); c.lineTo( b, y * h / v ); c.stroke(); } );
				const p = new Path2D(); p.addPath( new Path2D( d ), new DOMMatrix( [ b / n, 0, 0, h / v, 0, 0 ] ) );
				c.strokeStyle = f.WEISS; c.lineWidth = 8; c.lineJoin = 'round'; c.stroke( p );
			},
		} ) ) return;
		if ( navigator.share ) navigator.share( { text, url } ).catch( () => {} );
		else navigator.clipboard?.writeText( `${ text } ${ url }` ).then( () => { meldung.textContent = 'Kopiert.'; }, () => { meldung.textContent = url; } );
	} );

	// Wer heute schon geraten hat, macht da weiter. Liegt die Seite über Mitternacht offen, lädt sie das neue Rätsel.
	if ( stand.nr === r.nr && Array.isArray( stand.tipps ) ) stand.tipps.slice( 0, VERSUCHE ).forEach( ( j ) => { if ( Number.isInteger( j ) && ! fertig() ) tippe( j ); } );
	addEventListener( 'visibilitychange', () => { if ( ! document.hidden && new Date().toLocaleDateString( 'sv-SE', { timeZone: 'Europe/Berlin' } ) > r.tag ) location.reload(); } );
	loesung.hidden = true;
	form.hidden = false;
	feld.classList.add( 'ist-bereit' );
	weiter( false );
	letzte = +regler.value;
} )();
