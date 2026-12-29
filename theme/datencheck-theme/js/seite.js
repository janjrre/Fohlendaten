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
	/* Nach dem Aufklappen soll der Fokus nicht verloren gehen. */
	document.querySelector( '.kommentare__neu' )?.addEventListener( 'toggle', ( e ) => { if ( e.target.open ) e.target.querySelector( 'textarea' )?.focus( { preventScroll: true } ); } );
} )();
