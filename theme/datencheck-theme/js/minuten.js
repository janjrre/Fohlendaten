/* „Minute für Minute“: Der Regler wählt eine Spielminute, Anzeige und Liste ziehen mit. Gespeichert wird nichts, die Minute steht nur in der Adresse. */
( () => {
	const main = document.querySelector( '.torzeit' ), d = JSON.parse( document.getElementById( 'm-daten' )?.textContent || 'null' );
	if ( ! main || ! d ) return;
	const $ = ( s ) => main.querySelector( s ), feld = $( '.torzeit__feld' ), regler = $( 'input' ), saeulen = [ ...main.querySelectorAll( '.torzeit__saeulen i' ) ], knoepfe = [ ...main.querySelectorAll( '[data-schritt]' ) ], liste = $( '.torzeit__liste ol' ), mehr = $( '[data-mehr]' );
	const MONATE = 'Januar Februar März April Mai Juni Juli August September Oktober November Dezember'.split( ' ' ), WORT = 'null eins zwei drei vier fünf sechs sieben acht neun zehn elf zwölf'.split( ' ' ), ZEIGEN = +mehr.dataset.mehr;
	const jetzt = new Date(), heute = jetzt.getFullYear() * 10000 + ( jetzt.getMonth() + 1 ) * 100 + jetzt.getDate();
	const monat = ( t ) => MONATE[ Math.floor( t / 100 ) % 100 - 1 ], jahr = ( t ) => Math.floor( t / 10000 );
	const el = ( n, t ) => { const e = document.createElement( n ); if ( t ) e.textContent = t; return e; };

	const lies = ( [ tag, name, gegner, stand, elfer ] ) => {
		const t = Math.abs( tag ), [ g, kurz, den ] = d.gegner[ gegner ], heim = tag > 0, saison = jahr( t ) - ( t % 10000 < 701 ? 1 : 0 ), am = `${ t % 100 }.\u00a0${ monat( t ) }\u00a0${ jahr( t ) }`;
		const zettel = d.zettel && saison >= 2009 ? `${ d.zettel }${ saison }-${ String( ( saison + 1 ) % 100 ).padStart( 2, '0' ) }/${ heim ? `gladbach-${ kurz }` : `${ kurz }-gladbach` }/` : '';
		return { t, stand, name: d.namen[ name ] + ( elfer ? ' (Elfmeter)' : '' ), wo: `${ heim ? `gegen ${ den }` : `${ g === 'HSV' ? 'beim' : 'bei' } ${ g }` }, ${ am }`, spiel: `beim ${ stand }${ heim ? '' : ' auswärts' } gegen ${ den }, ${ am }`, url: d.storys[ t ] || zettel };
	};
	const her = ( t ) => { const j = Math.floor( ( heute - t ) / 10000 ); return j > 1 ? `vor ${ WORT[ j ] || j } Jahren` : j === 1 ? 'vor einem Jahr' : `im ${ monat( t ) } ${ jahr( t ) }`; };
	const zeile = ( roh ) => {
		const s = lies( roh ), li = el( 'li' ), p = el( 'p' );
		if ( s.url ) { const a = el( 'a', s.name ); a.href = s.url; p.append( a ); } else p.append( s.name );
		p.append( el( 'small', s.wo ) );
		li.append( el( 'b', s.stand ), p );
		return li;
	};

	const ansage = el( 'p' );
	ansage.className = 'screen-reader-text';
	ansage.setAttribute( 'role', 'status' );
	feld.append( ansage );
	let gleich = 0, da = 0;
	const zeige = () => {
		const m = +regler.value, tore = d.tore[ m ], letztes = lies( tore[ 0 ] ), satz = `${ tore.length } ${ tore.length === 1 ? 'Tor' : 'Tore' }, das letzte ${ her( letztes.t ) }`;
		if ( m === da ) return;
		da = m;
		feld.style.setProperty( '--i', m - 1 );
		saeulen.forEach( ( s, i ) => s.classList.toggle( 'ist-da', i === m - 1 ) );
		$( '[data-minute]' ).textContent = `${ m }.`;
		$( '[data-satz]' ).textContent = satz;
		$( '[data-wer]' ).textContent = `${ letztes.name } ${ letztes.spiel }`;
		$( '[data-titel]' ).textContent = `Alle Tore in der ${ m }. Minute`;
		liste.replaceChildren( ...tore.slice( 0, ZEIGEN ).map( zeile ) );
		mehr.hidden = tore.length <= ZEIGEN;
		mehr.textContent = `Alle ${ tore.length } zeigen`;
		/* Am Rand nicht disabled: Ein gesperrter Knopf verliert den Fokus, und die Tastatur fängt oben auf der Seite neu an. */
		knoepfe.forEach( ( k ) => k.setAttribute( 'aria-disabled', String( +k.dataset.schritt < 0 ? m <= 1 : m >= 90 ) ) );
		regler.setAttribute( 'aria-valuetext', `${ m }. Minute: ${ satz }` );
	};
	/* Erst merken, wenn der Regler ruht: Safari lässt nur 100 Adresswechsel in 30 Sekunden zu. */
	let merker = 0;
	const setze = ( m, merken = true ) => { regler.value = m; zeige(); clearTimeout( merker ); if ( merken ) merker = setTimeout( () => history.replaceState( history.state, '', `#${ regler.value }` ), 300 ); };
	const ausAdresse = () => { const m = /^#(\d{1,2})$/.exec( location.hash ); if ( m && +m[ 1 ] >= 1 && +m[ 1 ] <= 90 ) setze( +m[ 1 ], false ); };

	regler.hidden = false;
	regler.addEventListener( 'input', zeige );
	regler.addEventListener( 'change', () => setze( regler.value ) );
	knoepfe.forEach( ( k ) => { k.hidden = false; k.addEventListener( 'click', () => {
		setze( +regler.value + +k.dataset.schritt );
		clearTimeout( gleich );
		gleich = setTimeout( () => { ansage.textContent = regler.getAttribute( 'aria-valuetext' ); }, 400 );
	} ); } );
	/* Der Knopf verschwindet, also geht der Fokus zum ersten neuen Tor. */
	mehr.addEventListener( 'click', () => {
		const neu = d.tore[ da ].slice( ZEIGEN ).map( zeile );
		liste.append( ...neu );
		mehr.hidden = true;
		const ziel = neu[ 0 ].querySelector( 'a' ) || neu[ 0 ];
		if ( ziel === neu[ 0 ] ) ziel.tabIndex = -1;
		ziel.focus( { preventScroll: true } );
	} );
	/* Die Minuten in der Reihe „am längsten“ stellen die Uhr. */
	main.querySelectorAll( '.torzeit__warten li' ).forEach( ( li ) => {
		const b = li.querySelector( 'b' ), k = el( 'button' );
		k.type = 'button';
		k.innerHTML = b.innerHTML;
		b.replaceChildren( k );
		k.addEventListener( 'click', () => { setze( parseInt( k.textContent, 10 ) ); feld.scrollIntoView( { block: 'start', behavior: matchMedia( '(prefers-reduced-motion:reduce)' ).matches ? 'auto' : 'smooth' } ); regler.focus( { preventScroll: true } ); } );
	} );
	addEventListener( 'hashchange', ausAdresse );
	zeige();
	ausAdresse();

	const knopf = $( '[data-bild]' );
	if ( ! window.dctBild ) return;
	knopf.hidden = false;
	knopf.addEventListener( 'click', () => {
		const tore = d.tore[ da ], letztes = lies( tore[ 0 ] ), hoch = Math.max( ...Object.values( d.tore ).map( ( t ) => t.length ) );
		window.dctBild( {
			ueber: `${ tore.length } Gladbacher Ligatore in dieser Minute`, zahl: `${ da }.`, satz: `Zuletzt ${ letztes.name }, ${ her( letztes.t ) }`, datei: `gladbach-${ da }-minute`,
			text: `${ da }. Minute: ${ tore.length } Gladbacher Ligatore seit 1965, das letzte ${ her( letztes.t ) }.`,
			grafikHoehe: 300,
			grafik: ( c, b, h, f ) => saeulen.forEach( ( s, i ) => {
				const alt = +s.style.getPropertyValue( '--a' ), neu = +s.style.getPropertyValue( '--b' ), x = Math.round( i * b / 90 ), w = Math.round( ( i + 1 ) * b / 90 ) - x - 2, k = h / hoch, ich = i === da - 1;
				c.fillStyle = ich ? f.GRAU : '#00803c'; c.fillRect( x, h - alt * k, w, alt * k );
				c.fillStyle = ich ? f.WEISS : f.GRUEN; c.fillRect( x, h - ( alt + neu ) * k, w, neu * k );
			} ),
		} );
	} );
} )();
