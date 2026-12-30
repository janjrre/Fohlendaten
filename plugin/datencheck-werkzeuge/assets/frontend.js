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

	// Aktiv ist das letzte Kapitel, dessen Überschrift oberhalb von 30 % der Fensterhöhe liegt.
	var links = document.querySelectorAll( '.dcw-toc a' );
	if ( links.length ) {
		var nachId = {};
		links.forEach( function ( a ) { nachId[ decodeURIComponent( a.hash.slice( 1 ) ) ] = a; } );
		var kapitel = Array.prototype.filter.call( document.querySelectorAll( '.entry-content h2[id]' ), function ( h ) { return nachId[ h.id ]; } );
		var aktiv = null;
		var wartet = false;
		var markieren = function () {
			wartet = false;
			var grenze = window.innerHeight * 0.3;
			var neu = null;
			kapitel.forEach( function ( h ) {
				if ( h.getBoundingClientRect().top <= grenze ) { neu = nachId[ h.id ]; }
			} );
			if ( neu === aktiv ) { return; }
			if ( aktiv ) { aktiv.classList.remove( 'ist-aktiv' ); aktiv.removeAttribute( 'aria-current' ); }
			if ( neu ) { neu.classList.add( 'ist-aktiv' ); neu.setAttribute( 'aria-current', 'true' ); }
			aktiv = neu;
		};
		var anstossen = function () {
			if ( ! wartet ) { wartet = true; window.requestAnimationFrame( markieren ); }
		};
		window.addEventListener( 'scroll', anstossen, { passive: true } );
		window.addEventListener( 'resize', anstossen );
		markieren();
	}

	// Meldung nach der Newsletter-Anmeldung vorlesen lassen: nach dem Neuladen wird sie fokussiert.
	var meldung = document.querySelector( '[data-dcw-fokus]' );
	if ( meldung ) { meldung.focus(); }
} )();
