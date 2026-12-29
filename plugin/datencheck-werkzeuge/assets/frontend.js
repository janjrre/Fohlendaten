/* Lesefortschritt und aktives Kapitel im Inhaltsverzeichnis. */
( function () {
	var balken = document.querySelector( '.dcw-fortschritt__balken' );
	var inhalt = document.querySelector( '.entry-content' );
	if ( balken && inhalt ) {
		var laufend = false;
		var aktualisieren = function () {
			var box = inhalt.getBoundingClientRect();
			var gesamt = box.height - window.innerHeight;
			var anteil = gesamt > 0 ? Math.min( 1, Math.max( 0, -box.top / gesamt ) ) : 1;
			balken.style.transform = 'scaleX(' + anteil + ')';
			laufend = false;
		};
		window.addEventListener( 'scroll', function () {
			if ( ! laufend ) { laufend = true; window.requestAnimationFrame( aktualisieren ); }
		}, { passive: true } );
		aktualisieren();
	}

	var links = document.querySelectorAll( '.dcw-toc a' );
	if ( links.length && 'IntersectionObserver' in window ) {
		var nachId = {};
		links.forEach( function ( a ) { nachId[ decodeURIComponent( a.hash.slice( 1 ) ) ] = a; } );
		var beobachter = new IntersectionObserver( function ( eintraege ) {
			eintraege.forEach( function ( e ) {
				if ( e.isIntersecting && nachId[ e.target.id ] ) {
					links.forEach( function ( a ) { a.classList.remove( 'ist-aktiv' ); a.removeAttribute( 'aria-current' ); } );
					nachId[ e.target.id ].classList.add( 'ist-aktiv' );
					nachId[ e.target.id ].setAttribute( 'aria-current', 'true' );
				}
			} );
		}, { rootMargin: '0px 0px -70% 0px' } );
		document.querySelectorAll( '.entry-content h2[id]' ).forEach( function ( h ) { beobachter.observe( h ); } );
	}

	// Meldung nach der Newsletter-Anmeldung vorlesen lassen: nach dem Neuladen wird sie fokussiert.
	var meldung = document.querySelector( '[data-dcw-fokus]' );
	if ( meldung ) { meldung.focus(); }
} )();
