/* „Gladbachs Torjäger“: Ein Spieler wird gewählt, seine Tore leuchten in den Säulen. Der Regler wählt die Saison. Gespeichert wird nichts, der Spieler steht nur in der Adresse. */
( () => {
	const main = document.querySelector( '.torjaeger' ), d = JSON.parse( document.getElementById( 't-daten' )?.textContent || 'null' );
	if ( ! main || ! d ) return;
	const $ = ( s ) => main.querySelector( s ), kopf = $( '.torjaeger__wahl' ), feld = $( '.torjaeger__feld' ), auswahl = $( '[data-spieler]' ), regler = $( '.torjaeger__bild input' ), saeulen = [ ...main.querySelectorAll( '.torjaeger__saeulen i' ) ], knoepfe = [ ...main.querySelectorAll( '[data-schritt]' ) ], schuetzen = $( '[data-schuetzen]' );
	const WORT = 'null ein zwei drei vier fünf sechs sieben acht neun zehn elf zwölf'.split( ' ' ), ZEIGEN = 5;
	const leute = d.leute.map( ( [ kurz, name, nach, liga, zeile, satz, saisons, seite, gesamt, bild ] ) => ( { kurz, name, nach, liga, zeile, satz, saisons, seite, gesamt, bild } ) ), nr = new Map( leute.map( ( l, i ) => [ l.kurz, i ] ) );
	const el = ( n, t ) => { const e = document.createElement( n ); if ( t ) e.textContent = t; return e; };
	const zeit = ( j ) => `${ j }/${ String( ( j + 1 ) % 100 ).padStart( 2, '0' ) }`, tore = ( i ) => +saeulen[ i ].style.getPropertyValue( '--n' );

	/* Die Auswahl: vorn die mit zehn und mehr Toren nach Platz, dann alle anderen nach dem Alphabet. */
	const gruppe = ( titel, liste ) => { const g = el( 'optgroup' ); g.label = titel; g.append( ...liste.map( ( l ) => new Option( `${ l.name }${ l.liga ? `, ${ l.liga }` : '' }`, l.kurz ) ) ); return g; };
	auswahl.append( gruppe( 'Zehn Tore und mehr', leute.filter( ( l ) => l.liga > 9 ) ), gruppe( 'Alle anderen von A bis Z', leute.filter( ( l ) => l.liga < 10 ).sort( ( a, b ) => a.nach.localeCompare( b.nach, 'de' ) || a.name.localeCompare( b.name, 'de' ) ) ) );

	const ansage = el( 'p' );
	ansage.className = 'screen-reader-text';
	ansage.setAttribute( 'role', 'status' );
	kopf.append( ansage );
	let wer = -1, gleich = 0;

	const saison = () => {
		const i = +regler.value, jahr = d.jahre[ i ], liste = leute.filter( ( l ) => l.saisons[ jahr ] ).sort( ( a, b ) => b.saisons[ jahr ] - a.saisons[ jahr ] ), koenig = d.koenige[ jahr ], titel = `${ zeit( jahr ) }: ${ tore( i ) } ${ tore( i ) === 1 ? 'Tor' : 'Tore' }${ saeulen[ i ].classList.contains( 'ist-zweite' ) ? ' in der 2. Liga' : '' }`;
		/* Der Gewählte steht immer dabei, auch wenn andere öfter trafen. */
		const vorn = liste.slice( 0, ZEIGEN ), ich = leute[ wer ];
		if ( ich?.saisons[ jahr ] && ! vorn.includes( ich ) ) vorn.push( ich );
		feld.style.setProperty( '--i', i );
		saeulen.forEach( ( s, k ) => s.classList.toggle( 'ist-da', k === i ) );
		$( '[data-saison]' ).textContent = titel;
		schuetzen.replaceChildren();
		vorn.forEach( ( l, k ) => {
			const rest = liste.length - vorn.length, b = el( l === ich ? 'b' : 'button', l.nach ), s = el( 'span' );
			if ( k ) schuetzen.append( k === vorn.length - 1 && ! rest ? ' und ' : ' ' );
			/* Der geklickte Knopf wird zum fetten Namen. Der Fokus bleibt dort, sonst finge die Tabtaste wieder ganz oben an. */
			if ( l !== ich ) { b.type = 'button'; b.addEventListener( 'click', () => { waehle( nr.get( l.kurz ), true, false ); schuetzen.querySelector( 'b' )?.focus( { preventScroll: true } ); } ); } else b.tabIndex = -1;
			s.append( b, `\u00a0${ l.saisons[ jahr ] }${ k < vorn.length - ( rest ? 1 : 2 ) ? ',' : '' }` );
			schuetzen.append( s );
			if ( k === vorn.length - 1 && rest ) schuetzen.append( ` und ${ rest === 1 ? 'ein anderer' : `${ WORT[ rest ] || rest } andere` }` );
		} );
		schuetzen.append( '.' );
		if ( koenig ) schuetzen.append( ` ${ leute[ nr.get( koenig[ 0 ] ) ]?.nach } wurde ${ koenig[ 1 ] ? `mit ${ koenig[ 1 ] } ` : '' }Torschützenkönig der Bundesliga.` );
		regler.setAttribute( 'aria-valuetext', `${ titel }, ${ vorn.map( ( l ) => `${ l.nach } ${ l.saisons[ jahr ] }` ).join( ', ' ) }` );
	};

	/* Ohne --springen bleibt die Saison stehen, etwa wenn der Spieler in der Saisonzeile gewählt wird. */
	const waehle = ( i, merken = true, springen = true ) => {
		if ( ! leute[ i ] ) return;
		wer = i;
		const l = leute[ i ], werte = Object.entries( l.saisons ), beste = werte.length ? +werte.reduce( ( a, b ) => ( b[ 1 ] > a[ 1 ] ? b : a ) )[ 0 ] : 0, name = $( '[data-name]' );
		$( '[data-zahl]' ).textContent = l.liga;
		if ( l.seite ) { const a = el( 'a', l.name ); a.href = l.seite; name.replaceChildren( a ); } else name.textContent = l.name;
		const gesicht = $( '[data-gesicht]' ), foto = el( 'img' );
		if ( l.bild ) { foto.src = l.bild; foto.alt = ''; foto.width = foto.height = 160; foto.className = 'gesicht'; }
		if ( ! l.bild || ! gesicht.querySelector( 'img' )?.src.endsWith( l.bild ) ) gesicht.replaceChildren( ...( l.bild ? [ foto ] : [] ) );
		$( '[data-zeile]' ).textContent = l.zeile;
		$( '[data-satz]' ).textContent = l.satz;
		const weg = $( '[data-weg]' );
		weg.hidden = ! l.seite;
		if ( l.seite ) { weg.href = l.seite; weg.textContent = l.gesamt ? `Alle ${ l.gesamt } Tore von ${ l.name }` : `Mehr über ${ l.name }`; }
		$( '[data-legende]' ).textContent = `Tore von ${ l.nach }`;
		auswahl.value = l.kurz;
		saeulen.forEach( ( s, k ) => { const n = l.saisons[ d.jahre[ k ] ] || 0; s.style.setProperty( '--tw', n ); s.style.setProperty( '--twl', Math.ceil( n / 2 ) ); s.style.setProperty( '--twr', Math.floor( n / 2 ) ); } );
		main.querySelectorAll( '.torjaeger__liste li' ).forEach( ( li ) => { const da = li.querySelector( '[data-wer]' ).dataset.wer === l.kurz; li.classList.toggle( 'ist-wahl', da ); li.querySelector( '[data-wer] a, [data-wer] button' )?.setAttribute( 'aria-current', da ); } );
		/* Am Rand nicht disabled: Ein gesperrter Knopf verliert den Fokus. */
		knoepfe.forEach( ( k ) => k.setAttribute( 'aria-disabled', String( +k.dataset.schritt < 0 ? i < 1 : i > leute.length - 2 ) ) );
		if ( springen && beste ) regler.value = d.jahre.indexOf( beste );
		saison();
		if ( ! merken ) return;
		history.replaceState( history.state, '', `#${ l.kurz }` );
		clearTimeout( gleich );
		gleich = setTimeout( () => { ansage.textContent = `${ l.name }${ l.liga ? `, ${ l.liga } ${ l.liga === 1 ? 'Tor' : 'Tore' }` : '' }. ${ l.zeile }. ${ l.satz }`.trim(); }, 400 );
	};
	const ausAdresse = () => { const i = nr.get( decodeURIComponent( location.hash.slice( 1 ) ) ); if ( i !== undefined ) waehle( i, false ); };

	auswahl.addEventListener( 'change', () => waehle( nr.get( auswahl.value ) ) );
	regler.addEventListener( 'input', saison );
	knoepfe.forEach( ( k ) => k.addEventListener( 'click', () => { if ( k.getAttribute( 'aria-disabled' ) !== 'true' ) waehle( wer + +k.dataset.schritt ); } ) );
	/* Wer keine eigene Seite hat, wird mit einem Tipp auf den Namen oben gewählt. */
	main.querySelectorAll( '[data-wer]' ).forEach( ( s ) => {
		if ( ! nr.has( s.dataset.wer ) || s.querySelector( 'a' ) ) return;
		const b = el( 'button', s.textContent );
		b.type = 'button';
		b.addEventListener( 'click', () => { waehle( nr.get( s.dataset.wer ) ); kopf.scrollIntoView( { block: 'start', behavior: matchMedia( '(prefers-reduced-motion:reduce)' ).matches ? 'auto' : 'smooth' } ); auswahl.focus( { preventScroll: true } ); } );
		s.replaceChildren( b );
	} );
	addEventListener( 'hashchange', ausAdresse );
	waehle( 0, false );
	ausAdresse();

	const knopf = $( '[data-bild]' );
	if ( ! window.dctBild ) return;
	knopf.addEventListener( 'click', () => {
		const l = leute[ wer ], hoch = Math.max( ...saeulen.map( ( s, i ) => tore( i ) ) );
		window.dctBild( {
			ueber: l.name, zahl: String( l.liga ), satz: l.liga === 1 ? 'Bundesligator für Gladbach' : 'Bundesligatore für Gladbach', datei: `gladbach-torjaeger-${ l.kurz }`,
			text: `${ l.name }: ${ l.liga } ${ l.liga === 1 ? 'Bundesligator' : 'Bundesligatore' } für Gladbach. ${ l.satz }`,
			grafikHoehe: 380,
			grafik: ( c, b, h, f ) => saeulen.forEach( ( s, i ) => {
				const alle = tore( i ), n = l.saisons[ d.jahre[ i ] ] || 0, x = Math.round( i * b / saeulen.length ), w = Math.round( ( i + 1 ) * b / saeulen.length ) - x - 3, k = h / hoch;
				c.fillStyle = '#55655c'; c.fillRect( x, h - alle * k, w, ( alle - n ) * k );
				c.fillStyle = s.classList.contains( 'ist-zweite' ) ? '#00803c' : f.GRUEN; c.fillRect( x, h - n * k, w, n * k );
			} ),
		} );
	} );
} )();
