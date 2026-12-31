/* Menü „Gastzugänge“: Link kopieren und teilen, Beiträge filtern. Ohne Skript geht alles andere trotzdem. */
( () => {
	const alle = ( was, in_ = document ) => [ ...in_.querySelectorAll( was ) ];
	const zeigen = ( e, an = true ) => { if ( e ) e.hidden = ! an; };

	alle( '.dcw-ga-link' ).forEach( ( zeile ) => {
		const feld = zeile.querySelector( 'input' );
		const kopie = zeile.querySelector( '[data-kopieren]' );
		const teilen = zeile.querySelector( '[data-teilen]' );
		const wort = kopie.textContent;
		zeigen( kopie );
		feld.addEventListener( 'focus', () => feld.select() );
		kopie.setAttribute( 'aria-live', 'polite' );
		kopie.addEventListener( 'click', async () => {
			let gut;
			try {
				await navigator.clipboard.writeText( feld.value );
				gut = true;
			} catch {
				feld.focus();
				feld.select();
				gut = document.execCommand( 'copy' );
			}
			kopie.textContent = gut ? 'Kopiert' : 'Bitte von Hand kopieren';
			setTimeout( () => { kopie.textContent = wort; }, 2500 );
		} );
		if ( navigator.share ) {
			zeigen( teilen );
			teilen.addEventListener( 'click', () => navigator.share( { text: teilen.dataset.teilen + ' ' + feld.value } ).catch( () => {} ) );
		}
	} );

	document.addEventListener( 'click', ( e ) => {
		const knopf = e.target.closest( '.dcw-ga [data-frage]' );
		if ( knopf && ! window.confirm( knopf.dataset.frage ) ) e.preventDefault();
	} );

	const form = document.querySelector( '.dcw-ga-formular' );
	if ( ! form ) return;

	const kasten = form.querySelector( '[data-auswahl]' );
	const art = () => zeigen( kasten, form.elements.art.value === 'auswahl' );
	alle( '[name="art"]', form ).forEach( ( r ) => r.addEventListener( 'change', art ) );
	art();

	const dauer = form.elements.dauer;
	const datum = () => zeigen( form.querySelector( '[data-datum]' ), dauer.value === 'datum' );
	dauer.addEventListener( 'change', datum );
	datum();

	const haken = alle( '[name="ids[]"]', form );
	const zahl = form.querySelector( '[data-zahl]' );
	const sichtbar = ( d ) => alle( '[name="ids[]"]', d ).filter( ( h ) => ! h.closest( 'li' ).hidden );
	const zaehlen = () => {
		const n = haken.filter( ( h ) => h.checked ).length;
		zahl.textContent = n + ' ausgewählt';
		alle( 'details', kasten ).forEach( ( d ) => {
			const knopf = d.querySelector( '[data-alle] button' );
			knopf.textContent = sichtbar( d ).every( ( h ) => h.checked ) ? 'Keine auswählen' : 'Alle auswählen';
		} );
	};
	alle( '[data-alle]', kasten ).forEach( ( p ) => {
		zeigen( p );
		p.addEventListener( 'click', ( e ) => {
			if ( ! e.target.closest( 'button' ) ) return;
			const diese = sichtbar( p.closest( 'details' ) );
			const an = ! diese.every( ( h ) => h.checked );
			diese.forEach( ( h ) => { h.checked = an; } );
			zaehlen();
		} );
	} );
	kasten.addEventListener( 'change', zaehlen );
	zaehlen();

	const suche = form.querySelector( '#ga-suche' );
	zeigen( form.querySelector( '[data-suche]' ) );
	suche.addEventListener( 'input', () => {
		const text = suche.value.trim().toLowerCase();
		haken.forEach( ( h ) => { h.closest( 'li' ).hidden = text !== '' && ! h.closest( 'li' ).textContent.toLowerCase().includes( text ); } );
		alle( 'details', kasten ).forEach( ( d ) => { d.hidden = ! sichtbar( d ).length; if ( text && ! d.hidden ) d.open = true; } );
		zaehlen();
	} );
	// Enter im Suchfeld soll nicht das ganze Formular abschicken.
	suche.addEventListener( 'keydown', ( e ) => { if ( e.key === 'Enter' ) e.preventDefault(); } );
} )();
