( function () {
	const eins = ( auswahl, wo = document ) => wo.querySelector( auswahl );
	const alle = ( auswahl, wo = document ) => Array.from( wo.querySelectorAll( auswahl ) );

	// Nachfragen, bevor etwas endgültig weg ist.
	alle( '[data-frage]' ).forEach( ( knopf ) => {
		knopf.addEventListener( 'click', ( e ) => {
			if ( ! window.confirm( knopf.dataset.frage ) ) {
				e.preventDefault();
			}
		} );
	} );

	// Das Menü entsteht vor der Seite und kennt eine eben gelesene Mail noch nicht.
	const seite = eins( '.fdp' );
	const marke = eins( '#fdp-zaehler' );
	if ( seite && marke && seite.dataset.neu !== undefined ) {
		marke.className = 'awaiting-mod count-' + seite.dataset.neu;
		marke.firstElementChild.textContent = seite.dataset.neu;
	}

	// Der Rahmen einer HTML-Mail wird so hoch wie ihr Inhalt.
	const rahmen = eins( 'iframe.fdp-html' );
	if ( rahmen ) {
		const messen = () => {
			const inhalt = rahmen.contentDocument;
			if ( inhalt && inhalt.body ) {
				rahmen.style.height = '0';
				rahmen.style.height = Math.min( 30000, inhalt.documentElement.scrollHeight + 4 ) + 'px';
			}
		};
		rahmen.addEventListener( 'load', messen );
		window.addEventListener( 'resize', messen );
		messen();
	}

	// Liste: alle auswählen, Knöpfe erst mit Auswahl.
	const liste = eins( '.fdp-liste' );
	if ( liste ) {
		const kaesten = alle( 'input[name="uids[]"]', liste );
		const gesamt = eins( '.fdp-alle', liste );
		const stand = () => {
			const an = kaesten.filter( ( k ) => k.checked ).length;
			alle( 'button[name="was"]', liste ).forEach( ( b ) => ( b.disabled = an === 0 ) );
			gesamt.checked = an === kaesten.length;
			gesamt.indeterminate = an > 0 && an < kaesten.length;
		};
		gesamt.addEventListener( 'change', () => {
			kaesten.forEach( ( k ) => ( k.checked = gesamt.checked ) );
			stand();
		} );
		kaesten.forEach( ( k ) => k.addEventListener( 'change', stand ) );
		window.addEventListener( 'pageshow', stand );
		stand();
	}

	// Schreiben: Text nicht versehentlich verlieren und nicht doppelt senden.
	const brief = eins( '.fdp-brief' );
	if ( brief ) {
		const text = eins( '#fdp-text' );
		const dateien = eins( '#fdp-anhaenge' );
		const meldung = eins( '.fdp-meldung' );
		const knopf = eins( '.fdp-senden button' );
		let geaendert = !! eins( '.notice-error' );
		let sendet = false;
		if ( text.hasAttribute( 'data-anfang' ) ) {
			text.focus();
			text.setSelectionRange( 0, 0 );
			text.scrollTop = 0;
		}
		brief.addEventListener( 'input', () => ( geaendert = true ) );
		brief.addEventListener( 'submit', ( e ) => {
			const summe = Array.from( dateien.files ).reduce( ( s, d ) => s + d.size, 0 );
			if ( sendet || summe > Number( brief.dataset.hoechstens ) ) {
				e.preventDefault();
				if ( ! sendet ) {
					meldung.textContent = 'Die Anhänge sind zusammen größer als 20 MB.';
				}
				return;
			}
			sendet = true;
			knopf.setAttribute( 'aria-disabled', 'true' );
			knopf.classList.add( 'disabled' );
			meldung.textContent = 'Wird gesendet …';
		} );
		window.addEventListener( 'beforeunload', ( e ) => {
			if ( geaendert && ! sendet ) {
				e.preventDefault();
			}
		} );
		window.addEventListener( 'pageshow', ( e ) => {
			if ( e.persisted ) {
				sendet = false;
				knopf.removeAttribute( 'aria-disabled' );
				knopf.classList.remove( 'disabled' );
				meldung.textContent = '';
			}
		} );
	}
} )();
