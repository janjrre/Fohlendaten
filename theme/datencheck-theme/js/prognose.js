/* Prognose: Ausgänge des nächsten Spieltags antippen, dann neu rechnen. Der Tipp bleibt nur in der offenen Seite. */
( () => {
	const kopf = document.querySelector( '[data-prognose]' ), teil = document.querySelector( '.halten' );
	if ( ! kopf || ! window.dctLaeufe ) return;
	const d = JSON.parse( kopf.dataset.prognose ), fest = new Map(), knoepfe = [ kopf, teil ].map( ( k ) => k?.querySelector( '[data-bild]' ) ).filter( Boolean );
	let stehtBei = d.jetzt;
	const hundert = ( w ) => { const r = Math.round( w * 100 ); return w > 0 && ! r ? 'unter 1' : w < 1 && r === 100 ? 'über 99' : `${ r }`; };
	if ( teil ) {
		const wert = teil.querySelector( '[data-wert]' ), text = teil.querySelector( '[data-text]' ), leer = teil.querySelector( '[data-leer]' ), stand = teil.querySelector( '.halten__stand' );
		// Teilen geht erst, wenn der neue Tipp fertig gerechnet ist.
		const sperre = ( an ) => knoepfe.slice( 1 ).forEach( ( k ) => { k.disabled = an; } );
		const zeige = ( ab, relegation ) => {
			stehtBei = [ ab, relegation ];
			stand.classList.remove( 'ist-dran' );
			sperre( false );
			wert.textContent = hundert( ab );
			text.textContent = fest.size ? `von 100 mit ${ fest.size === 1 ? 'diesem Tipp' : `diesen ${ fest.size } Tipps` }, vorher ${ hundert( d.jetzt[ 0 ] ) }` : 'von 100, ohne Tipp';
		};
		const rechne = () => {
			leer.hidden = ! fest.size;
			knoepfe.slice( 1 ).forEach( ( k ) => { k.hidden = ! fest.size || ! window.dctBild; } );
			stand.classList.toggle( 'ist-getippt', fest.size > 0 );
			if ( ! fest.size ) { window.dctLaeufe( null ); return zeige( ...d.jetzt ); }
			stand.classList.add( 'ist-dran' );
			sperre( true );
			window.dctLaeufe( d, fest, zeige );
		};
		teil.querySelectorAll( '[data-aus]' ).forEach( ( k ) => { k.disabled = false; } );
		teil.classList.add( 'ist-bereit' );
		teil.addEventListener( 'click', ( e ) => {
			const k = e.target.closest( 'button' );
			if ( ! k || 'bild' in k.dataset ) return;
			if ( 'leer' in k.dataset ) {
				fest.clear();
				teil.querySelectorAll( '[aria-pressed="true"]' ).forEach( ( b ) => b.setAttribute( 'aria-pressed', 'false' ) );
				teil.querySelector( '[data-aus]' ).focus( { preventScroll: true } );
				return rechne();
			}
			const li = k.closest( 'li' ), nr = +li.dataset.spiel, an = k.getAttribute( 'aria-pressed' ) === 'true';
			li.querySelectorAll( 'button' ).forEach( ( b ) => b.setAttribute( 'aria-pressed', String( b === k && ! an ) ) );
			if ( an ) fest.delete( nr ); else fest.set( nr, +k.dataset.aus );
			rechne();
		} );
	}

	if ( ! knoepfe.length || ! window.dctBild ) return;
	/* „wenn Gladbach gegen Bayern gewinnt“, nur bei einem einzigen Tipp */
	const wenn = () => {
		if ( fest.size > 1 ) return '';
		const [ [ nr, aus ] ] = fest, [ heim, gast ] = teil.querySelector( `[data-spiel="${ nr }"] [role="group"]` ).getAttribute( 'aria-label' ).split( ' gegen ' );
		if ( aus === 1 ) return `wenn ${ heim } gegen ${ gast } remis spielt`;
		return heim === 'Gladbach' || aus === 0 ? `wenn ${ heim } gegen ${ gast } ${ aus === 0 ? 'gewinnt' : 'verliert' }` : `wenn ${ gast } bei ${ heim } gewinnt`;
	};
	knoepfe[ 0 ].hidden = false;
	knoepfe.forEach( ( knopf, nr ) => knopf.addEventListener( 'click', () => {
		const werte = nr ? stehtBei : d.jetzt, ab = Math.round( werte[ 0 ] * 100 ), rel = Math.min( 100 - ab, Math.round( werte[ 1 ] * 100 ) ), zahl = hundert( werte[ 0 ] ), jetzt = hundert( d.jetzt[ 0 ] );
		window.dctBild( {
			ueber: 'Steigt Gladbach ab?', zahl, grafikHoehe: 330, datei: 'steigt-gladbach-ab', url: location.origin + location.pathname,
			farbe: '#fff',
			satz: nr ? `von 100 Fällen: direkter Abstieg, ${ fest.size > 1 ? `wenn meine ${ fest.size } Tipps stimmen` : wenn() }. Ohne Tipp sind es ${ jetzt }.` : 'von 100 Fällen: direkter Abstieg',
			text: nr ? `${ fest.size > 1 ? `Mit meinen ${ fest.size } Tipps steigt Gladbach in ${ zahl } von 100 Fällen direkt ab` : `In ${ zahl } von 100 Fällen steigt Gladbach direkt ab, ${ wenn() }` }. Ohne Tipp sind es ${ jetzt }.` : `In ${ zahl } von 100 Fällen steigt Gladbach direkt ab.`,
			grafik: ( c, b, h, f ) => {
				const s = 20, luecke = 8, w = ( b - ( s - 1 ) * luecke ) / s, k = Math.min( w, ( h - 4 * luecke ) / 5 );
				for ( let i = 0; i < 100; i++ ) { c.fillStyle = i >= 100 - ab ? f.DUMPF : i >= 100 - ab - rel ? f.GRAU : f.GRUEN; c.fillRect( ( i % s ) * ( w + luecke ), Math.floor( i / s ) * ( k + luecke ), w, k ); }
			},
		} );
	} ) );
} )();
