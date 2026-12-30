/* Rettungsrechner: zählt die getippten Punkte und färbt die früheren Spielzeiten. Der Tipp steht hinter dem # in der Adresse, sonst wird nichts gespeichert. */
( () => {
	const f = document.querySelector( '.rechner__innen' );
	if ( ! f ) return;
	const spiele = [ ...f.querySelectorAll( '.tipps li' ) ], jahre = [ ...f.querySelectorAll( '.grenze i' ) ];
	const bild = f.querySelector( '.grenze' ), zahl = f.querySelector( 'output b' ), urteil = f.querySelector( '.rechner__urteil' );
	const teilen = f.querySelector( '[data-teilen]' ), meldung = f.querySelector( '.rechner__teilen span' );
	const basis = +f.dataset.punkte, von = +bild.dataset.von, bis = +bild.dataset.bis, wert = { S: 3, U: 1, N: 0 };
	const tipp = ( li ) => li.querySelector( 'input:checked' )?.value || '';
	const setze = ( li, w ) => li.querySelectorAll( 'input' ).forEach( ( i ) => { i.checked = i.value === w; } );
	/* Der Link zählt nach Spieltagen, damit er auch nach verlegten Spielen noch stimmt. */
	const link = ( alle ) => {
		const tage = spiele.map( ( li ) => +li.dataset.tag ), a = Math.min( ...tage ), b = Math.max( ...tage );
		return a + Array.from( { length: b - a + 1 }, ( _, i ) => alle[ tage.indexOf( a + i ) ] || '-' ).join( '' );
	};
	const mal = ( n ) => n === 1 ? 'einer' : n;
	let text = '', warte = 0, fertig = false;

	/* Abstieg in 100 Fällen: Der Tipp steht fest, der Rest wird durchgespielt. */
	const p = f.dataset.prognose && window.dctLaeufe ? JSON.parse( f.dataset.prognose ) : null, abstieg = f.querySelector( '.rechner__prognose b' );
	const hundert = ( w ) => { const r = Math.round( w * 100 ); return w > 0 && ! r ? 'unter 1' : w < 1 && r === 100 ? 'über 99' : `${ r }`; };
	const prognose = ( alle ) => {
		clearTimeout( warte );
		const fest = new Map();
		spiele.forEach( ( li, i ) => { if ( alle[ i ] && li.dataset.spiel ) fest.set( +li.dataset.spiel, alle[ i ] === 'U' ? 1 : ( alle[ i ] === 'S' ) === ( 'heim' in li.dataset ) ? 0 : 2 ); } );
		if ( ! fest.size ) { window.dctLaeufe( null ); abstieg.textContent = hundert( p.jetzt[ 0 ] ); abstieg.classList.remove( 'ist-dran' ); return; }
		abstieg.classList.add( 'ist-dran' );
		abstieg.textContent = '…';
		warte = setTimeout( () => window.dctLaeufe( p, fest, ( ab ) => { abstieg.textContent = hundert( ab ); abstieg.classList.remove( 'ist-dran' ); } ), 120 );
	};

	/* In der Leiste steht nur das Nötigste, sonst springt ihre Höhe. Den ganzen Satz gibt es beim Teilen. */
	const rechne = ( merken = true ) => {
		const alle = spiele.map( tipp ), offen = alle.filter( ( t ) => ! t ).length;
		const punkte = basis + alle.reduce( ( s, t ) => s + ( wert[ t ] || 0 ), 0 );
		let drin = 0, relegation = 0;
		jahre.forEach( ( j ) => {
			const a = punkte > +j.dataset.p, b = ! a && punkte > +j.dataset.q;
			j.className = a ? 'ist-drin' : b ? 'ist-relegation' : '';
			drin += a; relegation += b;
		} );
		zahl.textContent = bild.querySelector( '.grenze__wir span' ).textContent = punkte;
		bild.classList.toggle( 'ist-links', punkte < von );
		bild.classList.toggle( 'ist-rechts', punkte > bis + 1 );
		bild.style.setProperty( '--p', Math.max( 0, Math.min( bis - von + 1, punkte - von ) ) );
		text = drin === jahre.length ? `Das hätte in allen ${ drin } Spielzeiten direkt gereicht.` : drin ? `Das hätte in ${ mal( drin ) } von ${ jahre.length } Spielzeiten direkt gereicht` + ( relegation ? `, in ${ mal( relegation ) } für Platz 16.` : '.' )
			: relegation ? `Das hätte in keiner Spielzeit direkt gereicht, in ${ mal( relegation ) } für Platz 16.` : 'Das hätte seit ' + f.dataset.seit + ' nie gereicht.';
		/* Solange noch Spiele offen sind, zählt der Weg bis zu der Marke, die meistens reichte. */
		const fehlt = +f.dataset.ziel - punkte;
		const rest = offen === 1 ? 'Ein Spiel' : `${ offen } Spiele`;
		urteil.textContent = offen === alle.length ? `Noch ${ offen } Spiele offen.`
			: offen && fehlt > 0 ? `${ rest } offen, noch ${ fehlt === 1 ? 'ein Punkt' : `${ fehlt } Punkte` } bis ${ f.dataset.ziel }.`
				: ( drin === jahre.length ? `Hätte in allen ${ drin } Spielzeiten gereicht.` : drin ? `Hätte in ${ mal( drin ) } von ${ jahre.length } Spielzeiten gereicht.` : relegation ? 'Hätte höchstens für Platz 16 gereicht.' : `Hätte seit ${ f.dataset.seit } nie gereicht.` ) + ( offen ? ` ${ rest } offen.` : '' );
		fertig = ! offen;
		f.classList.toggle( 'ist-getippt', offen < alle.length );
		teilen.hidden = offen === alle.length;
		meldung.textContent = '';
		if ( p && abstieg ) prognose( alle );
		if ( merken ) history.replaceState( null, '', offen === alle.length ? location.pathname + location.search : '#' + link( alle ) );
	};

	const spruch = () => fertig ? `Mein Tipp: Gladbach holt ${ zahl.textContent } Punkte. ${ text }` : `Mein Zwischenstand im Rettungsrechner: ${ zahl.textContent } Punkte. ${ urteil.textContent }`;

	/* Ein zweiter Klick auf dieselbe Antwort nimmt sie zurück. */
	let vorher = null;
	f.addEventListener( 'pointerdown', ( e ) => { const i = e.target.closest( 'label' )?.querySelector( 'input' ); vorher = i?.checked ? i : null; } );
	f.addEventListener( 'click', async ( e ) => {
		const i = e.target.closest( 'input' ), k = e.target.closest( 'button' );
		if ( i && i === vorher ) { i.checked = false; vorher = null; rechne(); }
		if ( ! k ) return;
		if ( k.dataset.folge ) spiele.forEach( ( li, n ) => setze( li, k.dataset.folge[ n ] ) );
		if ( 'heim' in k.dataset ) spiele.forEach( ( li ) => { if ( 'heim' in li.dataset ) setze( li, 'S' ); } );
		if ( 'leer' in k.dataset ) spiele.forEach( ( li ) => setze( li, '' ) );
		if ( 'teilen' in k.dataset ) {
			if ( await window.dctBild?.( {
				ueber: fertig ? 'Mein Tipp: So viele Punkte holt Gladbach in dieser Saison' : 'Mein Zwischenstand: So viele Punkte hat Gladbach', zahl: zahl.textContent, satz: fertig ? text : urteil.textContent, text: spruch(), url: location.href, datei: 'gladbach-tipp', grafikHoehe: 300,
				grafik: ( c, b, h, g ) => {
					const n = bis - von + 1, w = b / n, da = {}, p = Math.max( 0, Math.min( n, zahl.textContent - von ) );
					jahre.map( ( j ) => [ +j.dataset.p, j.className ] ).sort( ( x, y ) => x[ 0 ] - y[ 0 ] ).forEach( ( [ q, art ] ) => {
						const i = q - von, k = da[ i ] = ( da[ i ] || 0 ) + 1, s = Math.min( w - 6, 44 ), x = i * w + ( w - s ) / 2, y = h - 44 - k * ( s + 6 );
						c.fillStyle = art === 'ist-drin' ? g.GRUEN : art === 'ist-relegation' ? g.GRAU : g.DUMPF;
						c.fillRect( x, y, s, s );
					} );
					c.fillStyle = g.WEISS; c.fillRect( 0, h - 44, b, 3 ); c.fillRect( Math.min( b - 5, p * w - 2 ), 0, 5, h - 38 );
					c.font = '400 28px Instrument'; c.fillStyle = g.MATT; c.textAlign = 'center';
					for ( let i = 0; i < n; i += Math.ceil( 48 / w ) ) c.fillText( von + i, i * w + w / 2, h - 8 );
					c.textAlign = 'left';
				},
			} ) ) return;
			const inhalt = { title: document.title, text: spruch(), url: location.href };
			if ( navigator.share ) navigator.share( inhalt ).catch( () => {} );
			else navigator.clipboard?.writeText( inhalt.text + ' ' + inhalt.url ).then( () => { meldung.textContent = 'Kopiert. Du kannst den Tipp jetzt einfügen.'; }, () => { meldung.textContent = 'Kopier einfach die Adresse dieser Seite, dein Tipp steht darin.'; } );
			return;
		}
		rechne();
	} );
	f.addEventListener( 'change', () => rechne() );
	f.addEventListener( 'submit', ( e ) => e.preventDefault() );

	const lies = () => {
		const m = /^#(\d{1,2})([SUN-]{1,34})$/.exec( location.hash );
		if ( ! m ) return false;
		spiele.forEach( ( li ) => setze( li, m[ 2 ][ li.dataset.tag - m[ 1 ] ] || '' ) );
		return true;
	};
	addEventListener( 'hashchange', () => { if ( lies() ) rechne( false ); } );
	f.classList.add( 'ist-bereit' );
	lies();
	rechne( false );
} )();
