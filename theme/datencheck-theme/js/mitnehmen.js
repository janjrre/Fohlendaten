/**
 * Daten zum Mitnehmen: Die Reiter blättern in der Arbeitsmappe. Das offene Blatt steht in der Adresse, gemerkt wird nichts.
 */
( function () {
	'use strict';
	var seite = document.querySelector( '[data-csv]' );
	if ( ! seite ) {
		return;
	}
	var blaetter = Array.from( seite.querySelectorAll( '.csv__datei' ) );
	var reiter   = Array.from( seite.querySelectorAll( '.csv__reiter a' ) );
	var zeige    = function ( id ) {
		if ( ! blaetter.some( function ( b ) { return b.id === id; } ) ) {
			return false;
		}
		blaetter.forEach( function ( b ) {
			b.hidden = b.id !== id;
			b.classList.toggle( 'ist-offen', b.id === id );
		} );
		reiter.forEach( function ( a ) {
			if ( a.hash === '#' + id ) {
				a.setAttribute( 'aria-current', 'true' );
				var band = a.closest( 'ul' );
				var li   = a.parentNode;
				if ( li.offsetLeft < band.scrollLeft || li.offsetLeft + li.offsetWidth > band.scrollLeft + band.clientWidth ) {
					band.scrollLeft = li.offsetLeft - ( band.clientWidth - li.offsetWidth ) / 2;
				}
			} else {
				a.removeAttribute( 'aria-current' );
			}
		} );
		return true;
	};
	reiter.forEach( function ( a ) {
		a.addEventListener( 'click', function ( e ) {
			if ( e.ctrlKey || e.metaKey || e.shiftKey || ! zeige( a.hash.slice( 1 ) ) ) {
				return;
			}
			e.preventDefault();
			history.replaceState( { eigen: 1 }, '', a.hash );
		} );
	} );
	var vonAdresse = function () {
		if ( zeige( location.hash.slice( 1 ) ) ) {
			seite.querySelector( '.csv__reiter' ).scrollIntoView( { block: 'start' } );
			return true;
		}
		return false;
	};
	window.addEventListener( 'hashchange', vonAdresse );
	if ( ! vonAdresse() ) {
		zeige( blaetter[ 0 ].id );
	}
}() );
