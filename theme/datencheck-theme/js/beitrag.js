/* Das Inhaltsverzeichnis ist auf dem Handy zugeklappt und steht auf dem Desktop offen am Rand. */
( () => {
	const inhalt = document.querySelector( '.dcw-toc details' ), breit = matchMedia( '(min-width:60rem)' );
	if ( ! inhalt ) return;
	const stelle = () => { inhalt.open = breit.matches; };
	stelle();
	breit.addEventListener( 'change', stelle );
} )();

/* Fachbegriffe antippen: Die Erklärung klappt am Wort auf, auf dem Handy am unteren Rand. */
document.querySelectorAll( 'a.begriff' ).forEach( ( link ) => {
	const karte = document.getElementById( link.dataset.begriff );
	if ( ! karte?.showPopover ) return;
	karte.hidden = false;
	link.setAttribute( 'aria-haspopup', 'dialog' );
	link.addEventListener( 'click', ( e ) => {
		if ( e.ctrlKey || e.metaKey || e.shiftKey ) return;
		e.preventDefault();
		karte.wort = link;
		karte.showPopover();
		if ( matchMedia( '(min-width:40rem)' ).matches ) {
			const l = link.getClientRects()[ 0 ], k = karte.getBoundingClientRect(), unten = l.bottom + k.height + 20 < innerHeight;
			karte.style.left = `${ Math.max( 16, Math.min( l.left - 20, document.documentElement.clientWidth - k.width - 16 ) ) + scrollX }px`;
			karte.style.top = `${ ( unten ? l.bottom + 8 : Math.max( 16, l.top - k.height - 8 ) ) + scrollY }px`;
		} else karte.removeAttribute( 'style' );
		karte.focus( { preventScroll: true } );
	} );
	karte.querySelector( 'button' ).addEventListener( 'click', () => karte.hidePopover() );
	/* Die Karten stehen am Ende des Beitrags. Mit der Tabtaste geht es trotzdem am Wort weiter. */
	karte.addEventListener( 'keydown', ( e ) => {
		if ( e.key !== 'Tab' ) return;
		const ziele = karte.querySelectorAll( 'a, button' ), raus = e.shiftKey ? [ karte, ziele[ 0 ] ].includes( document.activeElement ) : document.activeElement === ziele[ ziele.length - 1 ];
		if ( ! raus ) return;
		karte.hidePopover();
		karte.wort.focus( { preventScroll: true } );
		if ( e.shiftKey ) e.preventDefault();
	} );
} );
