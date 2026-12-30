/* Einwilligung für externe Medien. Speichert nur die Auswahl, sonst nichts. */
( function () {
	var cfg = window.dcwEinwilligung || { version: 1, banner: true };
	var NAME = 'dcw_einwilligung';
	var TAGE = 180;

	function lesen() {
		var m = document.cookie.match( new RegExp( '(?:^|; )' + NAME + '=([^;]*)' ) );
		if ( ! m ) { return null; }
		var teile = decodeURIComponent( m[ 1 ] ).split( '|' );
		if ( parseInt( teile[ 0 ], 10 ) !== parseInt( cfg.version, 10 ) ) { return null; }
		return { medien: teile[ 1 ] === '1' };
	}

	function speichern( medien ) {
		var wert = cfg.version + '|' + ( medien ? '1' : '0' ) + '|' + Math.floor( Date.now() / 1000 );
		var ablauf = new Date( Date.now() + TAGE * 864e5 ).toUTCString();
		var sicher = location.protocol === 'https:' ? '; Secure' : '';
		document.cookie = NAME + '=' + encodeURIComponent( wert ) + '; expires=' + ablauf + '; path=/; SameSite=Lax' + sicher;
	}

	function laden( platzhalter ) {
		var vorlage = platzhalter.querySelector( 'template.dcw-extern__vorlage' );
		if ( ! vorlage ) { return; }
		var inhalt = vorlage.content.cloneNode( true );
		var huelle = document.createElement( 'div' );
		huelle.className = 'dcw-extern__geladen';
		huelle.appendChild( inhalt );
		var hatteFokus = platzhalter.contains( document.activeElement );
		platzhalter.replaceWith( huelle );
		// Der Knopf ist weg: Fokus auf den geladenen Inhalt, damit Tastaturnutzer nicht am Seitenanfang landen.
		if ( hatteFokus ) {
			huelle.tabIndex = -1;
			huelle.focus( { preventScroll: true } );
		}
		// Skripte aus Einbettungen (z. B. X) müssen neu erzeugt werden, damit sie laufen.
		huelle.querySelectorAll( 'script' ).forEach( function ( alt ) {
			var neu = document.createElement( 'script' );
			for ( var i = 0; i < alt.attributes.length; i++ ) { neu.setAttribute( alt.attributes[ i ].name, alt.attributes[ i ].value ); }
			neu.text = alt.text;
			alt.replaceWith( neu );
		} );
	}

	function alleLaden() {
		// Nur Dienste, die im Hinweis genannt sind. Alles andere lädt nur einzeln per Klick.
		document.querySelectorAll( '.dcw-extern[data-dcw-bekannt]' ).forEach( laden );
	}

	// Platzhalter: Einzeln laden oder für immer erlauben.
	document.addEventListener( 'click', function ( e ) {
		var knopf = e.target.closest( '.dcw-extern__laden' );
		if ( ! knopf ) { return; }
		var platzhalter = knopf.closest( '.dcw-extern' );
		var immer = platzhalter.querySelector( '.dcw-extern__immer input' );
		if ( immer && immer.checked ) {
			speichern( true );
			bannerZu();
			alleLaden();
		}
		if ( platzhalter.isConnected ) { laden( platzhalter ); }
	} );

	// Banner
	var banner = document.querySelector( '.dcw-einwilligung' );
	var auswahl = banner && banner.querySelector( '.dcw-einwilligung__auswahl' );
	var medienBox = banner && banner.querySelector( '.dcw-einwilligung__medien' );
	var speichernKnopf = banner && banner.querySelector( '[data-dcw-wahl="speichern"]' );
	var anpassenKnopf = banner && banner.querySelector( '[data-dcw-wahl="anpassen"]' );
	var zuvorFokus = null;

	function bannerAuf( mitAuswahl ) {
		if ( ! banner ) { return; }
		var stand = lesen();
		medienBox.checked = !! ( stand && stand.medien );
		auswahl.hidden = ! mitAuswahl;
		speichernKnopf.hidden = ! mitAuswahl;
		anpassenKnopf.hidden = !! mitAuswahl;
		banner.hidden = false;
		platzSchaffen();
		zuvorFokus = document.activeElement;
		// Der Fokus geht auf den ganzen Hinweis, sonst überspringt er Text und Auswahl.
		banner.focus( { preventScroll: true } );
	}

	function bannerZu() {
		if ( ! banner || banner.hidden ) { return; }
		banner.hidden = true;
		document.documentElement.style.scrollPaddingBottom = '';
		if ( zuvorFokus && zuvorFokus.focus ) { zuvorFokus.focus( { preventScroll: true } ); }
	}

	// Solange der Hinweis offen ist, scrollt der Browser fokussierte Elemente über ihn (WCAG 2.4.11).
	function platzSchaffen() {
		var innen = banner.querySelector( '.dcw-einwilligung__innen' );
		document.documentElement.style.scrollPaddingBottom = ( innen.offsetHeight + 24 ) + 'px';
	}

	if ( banner ) {
		window.addEventListener( 'resize', function () {
			if ( ! banner.hidden ) { platzSchaffen(); }
		} );
		// Escape schließt den Hinweis für diesen Seitenaufruf, ohne etwas zu speichern.
		document.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'Escape' && ! banner.hidden ) { bannerZu(); }
		} );
		banner.addEventListener( 'click', function ( e ) {
			var k = e.target.closest( '[data-dcw-wahl]' );
			if ( ! k ) { return; }
			var wahl = k.getAttribute( 'data-dcw-wahl' );
			if ( wahl === 'anpassen' ) { bannerAuf( true ); return; }
			var medien = wahl === 'alle' || ( wahl === 'speichern' && medienBox.checked );
			var vorher = lesen();
			speichern( medien );
			bannerZu();
			if ( medien ) {
				alleLaden();
			} else if ( vorher && vorher.medien ) {
				// Zustimmung zurückgezogen: neu laden, damit geladene Inhalte verschwinden.
				location.reload();
			}
		} );
	}

	document.addEventListener( 'click', function ( e ) {
		if ( e.target.closest( '.dcw-einwilligung-oeffnen' ) ) {
			e.preventDefault();
			bannerAuf( true );
		}
	} );

	var stand = lesen();
	if ( stand && stand.medien ) {
		alleLaden();
	} else if ( ! stand && cfg.banner && document.querySelector( '.dcw-extern' ) ) {
		// Von selbst nur fragen, wenn auf dieser Seite wirklich etwas Externes steht.
		bannerAuf( false );
	}
} )();
