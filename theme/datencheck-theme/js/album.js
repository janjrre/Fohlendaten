// Gladbach in Bildern: Ein Tipp öffnet das Foto groß, von dort geht es mit Knöpfen, Pfeiltasten oder Wischen weiter.
( () => {
	const fenster = document.querySelector( '.gross' );
	const alle = [ ...document.querySelectorAll( '.album__fotos figure > a' ) ];
	if ( ! fenster?.showModal || ! alle.length ) {
		return;
	}
	const bild = fenster.querySelector( 'img' );
	const was = fenster.querySelector( '.gross__was' );
	const ort = fenster.querySelector( '.gross__ort a' );
	const spiel = fenster.querySelector( '.gross__spiel' );
	const stelle = fenster.querySelector( '.gross__oben span' );
	const ansage = fenster.querySelector( '[role="status"]' );
	let nr = 0;
	let still = 0;
	let zurueck = false;
	const anker = ( i ) => '#' + alle[ i ].closest( 'li' ).id;
	const zeigen = ( i ) => {
		nr = ( i + alle.length ) % alle.length;
		const klein = alle[ nr ].querySelector( 'img' );
		bild.removeAttribute( 'src' ); // Sonst steht bis zum Laden noch das vorige Foto über dem neuen Text.
		bild.sizes = '(min-width: 60rem) 72vw, 100vw';
		bild.srcset = klein.srcset;
		bild.width = klein.width;
		bild.height = klein.height;
		bild.src = alle[ nr ].href;
		bild.alt = klein.alt;
		was.innerHTML = alle[ nr ].closest( 'figure' ).querySelector( 'figcaption' ).innerHTML;
		was.querySelector( 'span' )?.setAttribute( 'id', 'gross-text' );
		ort.href = alle[ nr ].dataset.ort;
		ort.textContent = alle[ nr ].dataset.titel;
		spiel.hidden = ! alle[ nr ].dataset.spiel;
		spiel.firstElementChild.href = alle[ nr ].dataset.spiel || '#';
		stelle.textContent = ( nr + 1 ) + ' von ' + alle.length;
		fenster.scrollTop = was.parentElement.scrollTop = 0;
	};
	// Zum zuletzt gezeigten Foto, sonst liegt der Fokus unsichtbar weiter unten.
	const hin = () => {
		alle[ nr ].focus( { preventScroll: true } );
		alle[ nr ].closest( 'li' ).scrollIntoView( { block: 'nearest', inline: 'nearest' } );
	};
	const oeffnen = ( i ) => {
		zeigen( i );
		fenster.showModal();
		document.documentElement.classList.add( 'hat-gross' );
	};
	alle.forEach( ( a ) => a.setAttribute( 'aria-haspopup', 'dialog' ) );
	alle.forEach( ( a, i ) => a.addEventListener( 'click', ( e ) => {
		if ( e.metaKey || e.ctrlKey || e.shiftKey ) {
			return;
		}
		e.preventDefault();
		oeffnen( i );
		history.scrollRestoration = 'manual'; // Beim Schließen rollt sonst der Browser an die alte Stelle zurück.
		history.pushState( { gross: true }, '', anker( i ) ); // Die Zurück-Taste am Handy schließt das Foto.
	} ) );
	const weiter = ( d ) => {
		zeigen( nr + d );
		// Beim Öffnen liest ein Vorleser Stelle, Bild und Text als Beschreibung des Fensters, beim Blättern steht dasselbe kurz in der Ansage.
		ansage.textContent = [ stelle.textContent + '.', bild.alt, was.querySelector( 'span' )?.textContent ].filter( Boolean ).join( ' ' );
		clearTimeout( still );
		still = setTimeout( () => ansage.textContent = '', 7000 );
		history.replaceState( history.state, '', anker( nr ) );
	};
	fenster.addEventListener( 'click', ( e ) => {
		const knopf = e.target.closest( 'button' );
		if ( knopf?.dataset.weg ) {
			weiter( +knopf.dataset.weg );
		} else if ( knopf || e.target === fenster || e.target.classList.contains( 'gross__bild' ) ) {
			fenster.close();
		}
	} );
	// Am Dokument, weil der Fokus nach einem Klick auf den Text nicht mehr im Fenster ist.
	document.addEventListener( 'keydown', ( e ) => {
		if ( fenster.open && ! e.altKey && ! e.metaKey && ( 'ArrowRight' === e.key || 'ArrowLeft' === e.key ) ) {
			e.preventDefault();
			weiter( 'ArrowRight' === e.key ? 1 : -1 );
		}
	} );
	let start = null;
	fenster.addEventListener( 'touchstart', ( e ) => {
		start = 1 === e.touches.length ? [ e.touches[ 0 ].clientX, e.touches[ 0 ].clientY ] : null;
	}, { passive: true } );
	fenster.addEventListener( 'touchend', ( e ) => {
		const x = start ? e.changedTouches[ 0 ].clientX - start[ 0 ] : 0;
		if ( start && Math.abs( x ) > 50 && Math.abs( x ) > 2 * Math.abs( e.changedTouches[ 0 ].clientY - start[ 1 ] ) && ! ( window.visualViewport?.scale > 1.05 ) ) {
			weiter( x < 0 ? 1 : -1 );
		}
		start = null;
	}, { passive: true } );
	fenster.addEventListener( 'close', () => {
		document.documentElement.classList.remove( 'hat-gross' );
		if ( history.state?.gross ) {
			zurueck = true;
			history.back();
		} else if ( location.hash.startsWith( '#foto-' ) ) {
			history.replaceState( null, '', location.pathname + location.search );
		}
		hin();
	} );
	window.addEventListener( 'popstate', () => {
		if ( fenster.open ) {
			fenster.close();
		} else if ( zurueck ) {
			hin();
		}
		zurueck = false;
		setTimeout( () => { history.scrollRestoration = 'auto'; }, 100 ); // Safari rollt erst nach diesem Ereignis und fragt dann noch einmal nach.
	} );
	// Ein geteilter Link wie /fotos/#foto-123 öffnet das Foto gleich.
	const gleich = alle.findIndex( ( a, i ) => anker( i ) === location.hash );
	if ( gleich >= 0 && ! history.state?.gross ) {
		oeffnen( gleich );
		// Der Browser springt danach noch zum Anker, mal vor und mal nach dem Laden, und nimmt dabei den Fokus mit.
		fenster.addEventListener( 'focusout', () => setTimeout( () => fenster.open && ! fenster.contains( document.activeElement ) && fenster.querySelector( '[autofocus]' ).focus() ), { once: true } );
	}
} )();
