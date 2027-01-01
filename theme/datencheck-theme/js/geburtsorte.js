/* „Die Geburtsorte“: Der Regler wählt die Saison, ein Tipp auf die Karte den nächsten Punkt. Gespeichert wird nichts, die Auswahl steht nur in der Adresse. */
( () => {
	const main = document.querySelector( '.wiege' ), d = JSON.parse( document.getElementById( 'w-daten' )?.textContent || 'null' );
	if ( ! main || ! d ) return;
	const $ = ( s ) => main.querySelector( s ), karte = $( '.wiege__karte' ), regler = $( '.wiege__regler input' ), knoepfe = [ ...main.querySelectorAll( '[data-schritt]' ) ], kreis = $( '.wiege__da' ), liste = $( '[data-liste]' ), ohne = $( '[data-ohne]' ), ansage = $( '[data-ansage]' );
	const leute = d.leute.map( ( [ id, name, ort, km, x, y, seite, bild, saisons, weg, hier ] ) => ( { id, name, ort, km, x, y, seite, bild, saisons: new Set( saisons ), weg, hier } ) );
	const WORT = 'null einem zwei drei vier fünf sechs sieben acht neun zehn elf zwölf'.split( ' ' );
	const el = ( n, t ) => { const e = document.createElement( n ); if ( t ) e.textContent = t; return e; };
	const zeit = ( j ) => `${ j }/${ String( ( j + 1 ) % 100 ).padStart( 2, '0' ) }`, zahl = ( km ) => ( km >= 1000 ? Math.round( km / 10 ) * 10 : km ).toLocaleString( 'de-DE' );
	const name = ( l ) => { if ( ! l.seite ) return document.createTextNode( l.name ); const a = el( 'a', l.name ); a.href = l.seite; return a; };
	const punkte = ( p, art ) => p.map( ( l ) => `M${ art }${ l.x } ${ l.y }${ art ? '' : 'h0' }` ).join( '' );
	let wer = null, jahr = +regler.value, gleich = 0;

	const ring = ( l ) => { kreis.removeAttribute( 'hidden' ); kreis.setAttribute( 'cx', l.x ); kreis.setAttribute( 'cy', l.y ); };
	const sage = ( text ) => { clearTimeout( gleich ); gleich = setTimeout( () => { ansage.textContent = text; }, 500 ); };

	/* Die Karteikarte: am Handy gleich unter der Karte, am Computer unter dem Regler. */
	const zeige = ( l ) => {
		wer = l;
		ring( l );
		$( '[data-name]' ).replaceChildren( name( l ) );
		$( '[data-ort]' ).textContent = l.ort;
		$( '[data-weg]' ).textContent = l.weg;
		$( '[data-hier]' ).textContent = `In Gladbach ${ l.hier }`;
		const gesicht = $( '[data-gesicht]' );
		$( '.wiege__wer' ).classList.toggle( 'ohne-bild', ! l.bild );
		if ( l.bild ) { const b = el( 'img' ); b.src = l.bild; b.alt = ''; b.width = b.height = 160; b.className = 'gesicht'; gesicht.replaceChildren( b ); } else gesicht.replaceChildren();
		liste.querySelectorAll( 'li' ).forEach( ( z ) => z.classList.toggle( 'ist-da', z.dataset.wer === l.id ) );
	};

	const saison = ( j ) => {
		jahr = Math.min( +regler.max, Math.max( +regler.min, j ) );
		const team = leute.filter( ( l ) => l.saisons.has( jahr ) ), n = team.length, fehlen = d.ohne[ jahr ] || 0;
		if ( ! n ) return;
		const mitte = Math.round( ( team[ ( n - 1 ) >> 1 ].km + team[ n >> 1 ].km ) / 2 ), satz = `Die Hälfte der Mannschaft ist${ fehlen ? ', soweit wir es wissen,' : '' } höchstens ${ zahl( mitte ) } Kilometer entfernt geboren.`;
		regler.value = jahr;
		regler.setAttribute( 'aria-valuetext', `${ zeit( jahr ) }, die Hälfte höchstens ${ zahl( mitte ) } Kilometer` );
		knoepfe.forEach( ( k ) => k.setAttribute( 'aria-disabled', String( +k.dataset.schritt < 0 ? jahr === +regler.min : jahr === +regler.max ) ) );
		$( '[data-saison]' ).textContent = zeit( jahr );
		$( '[data-satz]' ).textContent = satz;
		$( '[data-team]' ).textContent = `${ n } Spieler, von nah nach fern`;
		karte.querySelector( '.wiege__punkte.ist-hell' ).setAttribute( 'd', punkte( team, '' ) );
		karte.querySelector( '.wiege__strahlen' ).setAttribute( 'd', punkte( team, '0 0L' ) );
		liste.replaceChildren( ...team.map( ( l ) => {
			const z = el( 'li' ), b = el( 'b', zahl( l.km ) ), s = el( 'span' );
			z.dataset.wer = l.id;
			b.append( el( 'span', ' km' ) );
			s.append( name( l ), el( 'small', l.ort ) );
			z.append( b, s );
			return z;
		} ) );
		ohne.hidden = ! fehlen;
		ohne.textContent = `Bei ${ WORT[ fehlen ] || fehlen } Spieler${ fehlen === 1 ? '' : 'n' } dieser Saison kennen wir den Geburtsort nicht.`;
		zeige( wer && wer.saisons.has( jahr ) && wer.fest ? wer : team[ n - 1 ] );
		return satz;
	};

	const merke = ( wert ) => history.replaceState( null, '', `#${ wert }` );
	const waehle = ( l, merken = true ) => {
		leute.forEach( ( x ) => { x.fest = x === l; } );
		zeige( l );
		if ( merken ) merke( l.id );
		sage( `${ l.name }, geboren in ${ l.ort }. ${ l.weg }.` );
	};

	regler.addEventListener( 'input', () => saison( +regler.value ) );
	regler.addEventListener( 'change', () => merke( jahr ) );
	knoepfe.forEach( ( k ) => k.addEventListener( 'click', () => {
		if ( k.getAttribute( 'aria-disabled' ) === 'true' ) return;
		const satz = saison( jahr + +k.dataset.schritt );
		merke( jahr );
		sage( `${ zeit( jahr ) }. ${ satz }` );
	} ) );

	/* Der nächste Punkt zählt, wer gerade leuchtet, hat etwas Vorsprung. */
	karte.addEventListener( 'click', ( e ) => {
		const r = karte.getBoundingClientRect(), k = 1008 / r.width, x = ( e.clientX - r.left ) * k - 504, y = ( e.clientY - r.top ) * k - 504;
		const weit = ( l ) => Math.hypot( l.x - x, l.y - y ) - ( l.saisons.has( jahr ) ? 9 : 0 ), l = leute.reduce( ( a, b ) => ( weit( b ) < weit( a ) ? b : a ) );
		if ( weit( l ) < Math.max( 26, 22 * k ) ) waehle( l );
	} );

	/* Wer in der Liste steht, wird auf der Karte umrandet, solange die Maus oder der Fokus dort ist. */
	const aus = ( e ) => { const z = e.target.closest?.( 'li' ), l = z && leute.find( ( x ) => x.id === z.dataset.wer ); if ( l ) ring( l ); };
	liste.addEventListener( 'pointerover', ( e ) => { if ( e.pointerType === 'mouse' ) aus( e ); } );
	liste.addEventListener( 'focusin', aus );
	[ 'pointerleave', 'focusout' ].forEach( ( t ) => liste.addEventListener( t, () => wer && ring( wer ) ) );

	const ausAdresse = () => {
		const h = decodeURIComponent( location.hash.slice( 1 ) ), l = leute.find( ( x ) => x.id === h );
		if ( l ) {
			leute.forEach( ( x ) => { x.fest = x === l; } );
			wer = l;
			const s = [ ...l.saisons ];
			if ( s.length && ! l.saisons.has( jahr ) ) saison( s[ s.length >> 1 ] ); else zeige( l );
		} else if ( /^\d{4}$/.test( h ) ) saison( +h );
	};
	/* Am Handy wäre die Liste länger als der Rest, dort geht sie erst auf einen Tipp auf. */
	if ( matchMedia( '(max-width: 39.99rem)' ).matches ) $( '.wiege__team' ).open = false;
	addEventListener( 'hashchange', ausAdresse );
	ausAdresse();
} )();
