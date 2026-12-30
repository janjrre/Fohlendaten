/* Prognose: Ausgänge des nächsten Spieltags antippen, dann neu rechnen. Der Tipp bleibt nur in der offenen Seite. */
( () => {
	const kopf = document.querySelector( '[data-prognose]' ), teil = document.querySelector( '.halten' );
	if ( ! kopf || ! window.dctLaeufe ) return;
	const d = JSON.parse( kopf.dataset.prognose ), fest = new Map();
	const hundert = ( w ) => { const r = Math.round( w * 100 ); return w > 0 && ! r ? 'unter 1' : w < 1 && r === 100 ? 'über 99' : `${ r }`; };
	if ( teil ) {
		const wert = teil.querySelector( '[data-wert]' ), text = teil.querySelector( '[data-text]' ), leer = teil.querySelector( '[data-leer]' ), stand = teil.querySelector( '.halten__stand' );
		const zeige = ( ab ) => {
			stand.classList.remove( 'ist-dran' );
			wert.textContent = hundert( ab );
			text.textContent = fest.size ? `von 100 mit ${ fest.size === 1 ? 'diesem Tipp' : `diesen ${ fest.size } Tipps` }, vorher ${ hundert( d.jetzt[ 0 ] ) }` : 'von 100, ohne Tipp';
		};
		const rechne = () => {
			leer.hidden = ! fest.size;
			stand.classList.toggle( 'ist-getippt', fest.size > 0 );
			if ( ! fest.size ) { window.dctLaeufe( null ); return zeige( d.jetzt[ 0 ] ); }
			stand.classList.add( 'ist-dran' );
			window.dctLaeufe( d, fest, zeige );
		};
		teil.querySelectorAll( '[data-aus]' ).forEach( ( k ) => { k.disabled = false; } );
		teil.classList.add( 'ist-bereit' );
		teil.addEventListener( 'click', ( e ) => {
			const k = e.target.closest( 'button' );
			if ( ! k ) return;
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

	const knopf = kopf.querySelector( '[data-bild]' );
	if ( ! knopf || ! window.dctBild ) return;
	knopf.hidden = false;
	knopf.addEventListener( 'click', () => {
		const feld = [ ...kopf.querySelectorAll( '.hundert i' ) ].map( ( i ) => i.className ), zahl = hundert( d.jetzt[ 0 ] );
		window.dctBild( {
			ueber: 'Steigt Gladbach ab?', zahl, satz: 'von 100 Fällen: direkter Abstieg', datei: 'steigt-gladbach-ab', text: `In ${ zahl } von 100 Fällen steigt Gladbach direkt ab.`, grafikHoehe: 330,
			grafik: ( c, b, h, f ) => {
				const s = 20, luecke = 8, w = ( b - ( s - 1 ) * luecke ) / s, k = Math.min( w, ( h - 4 * luecke ) / 5 );
				feld.forEach( ( art, i ) => { c.fillStyle = art === 'ist-ab' ? f.DUMPF : art ? f.MATT : f.GRUEN; c.fillRect( ( i % s ) * ( w + luecke ), Math.floor( i / s ) * ( k + luecke ), w, k ); } );
			},
		} );
	} );
} )();
