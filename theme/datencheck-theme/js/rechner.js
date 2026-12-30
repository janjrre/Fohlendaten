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
	const mal = ( n ) => n === 1 ? 'einer' : n;
	let text = '';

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
		urteil.textContent = offen === alle.length ? `Noch ${ offen } Spiele offen.` : text + ( offen ? ` Noch ${ offen } offen.` : '' );
		f.classList.toggle( 'ist-getippt', offen < alle.length );
		teilen.hidden = offen === alle.length;
		meldung.textContent = '';
		if ( merken ) history.replaceState( null, '', offen === alle.length ? location.pathname + location.search : '#' + spiele[ 0 ].dataset.tag + alle.map( ( t ) => t || '-' ).join( '' ) );
	};

	/* Ein zweiter Klick auf dieselbe Antwort nimmt sie zurück. */
	let vorher = null;
	f.addEventListener( 'pointerdown', ( e ) => { const i = e.target.closest( 'label' )?.querySelector( 'input' ); vorher = i?.checked ? i : null; } );
	f.addEventListener( 'click', ( e ) => {
		const i = e.target.closest( 'input' ), k = e.target.closest( 'button' );
		if ( i && i === vorher ) { i.checked = false; vorher = null; rechne(); }
		if ( ! k ) return;
		if ( k.dataset.folge ) spiele.forEach( ( li, n ) => setze( li, k.dataset.folge[ n ] ) );
		if ( 'heim' in k.dataset ) spiele.forEach( ( li ) => { if ( 'heim' in li.dataset ) setze( li, 'S' ); } );
		if ( 'leer' in k.dataset ) spiele.forEach( ( li ) => setze( li, '' ) );
		if ( 'teilen' in k.dataset ) {
			const inhalt = { title: document.title, text: `Mein Tipp: Gladbach holt ${ zahl.textContent } Punkte. ${ text }`, url: location.href };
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
