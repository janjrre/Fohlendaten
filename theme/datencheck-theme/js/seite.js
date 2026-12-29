/* Menü mit Escape oder einem Klick daneben schließen, Hinweis an Tabellen, die breiter sind als der Bildschirm. */
( () => {
	const menue = document.querySelector( '.menue' );
	if ( menue ) {
		const knopf = menue.querySelector( 'summary' );
		addEventListener( 'keydown', ( e ) => {
			if ( e.key === 'Escape' && menue.open ) {
				menue.open = false;
				knopf.focus();
			}
		} );
		addEventListener( 'click', ( e ) => { if ( menue.open && ! menue.contains( e.target ) ) menue.open = false; } );
		menue.addEventListener( 'focusout', ( e ) => { if ( e.relatedTarget && ! menue.contains( e.relatedTarget ) ) menue.open = false; } );
	}
	const tabellen = document.querySelectorAll( '.wp-block-table' );
	const pruefe = () => tabellen.forEach( ( t ) => t.classList.toggle( 'ist-breit', t.scrollWidth > t.clientWidth + 4 ) );
	if ( tabellen.length ) {
		pruefe();
		addEventListener( 'resize', pruefe );
		document.fonts?.ready.then( pruefe );
	}
	/* Ist das Inhaltsverzeichnis höher als der Bildschirm, rückt das aktuelle Kapitel mit. */
	const inhalt = document.querySelector( '.dcw-toc' );
	if ( inhalt && 'MutationObserver' in window ) {
		new MutationObserver( () => {
			const a = inhalt.querySelector( '.ist-aktiv' );
			if ( a && inhalt.scrollHeight > inhalt.clientHeight + 8 && getComputedStyle( inhalt ).overflowY === 'auto' ) {
				inhalt.scrollTop += a.getBoundingClientRect().top - inhalt.getBoundingClientRect().top - inhalt.clientHeight / 2;
			}
		} ).observe( inhalt, { subtree: true, attributes: true, attributeFilter: [ 'class' ] } );
	}
	/* Nach dem Aufklappen soll der Fokus nicht verloren gehen. */
	const neu = document.querySelector( '.kommentare__neu' );
	if ( neu ) {
		let selbst = false;
		neu.addEventListener( 'toggle', () => {
			if ( neu.open && ! selbst ) neu.querySelector( 'textarea' )?.focus( { preventScroll: true } );
			selbst = false;
		} );
		/* Kommt jemand nach einer Fehlermeldung zurück, steht der Kommentar noch im Feld. Dann bleibt das Formular offen. */
		addEventListener( 'pageshow', () => setTimeout( () => {
			if ( ! neu.open && neu.querySelector( 'textarea' )?.value.trim() ) selbst = neu.open = true;
		}, 60 ) );
	}
} )();
