/* Das Inhaltsverzeichnis ist auf dem Handy zugeklappt und steht auf dem Desktop offen am Rand. */
( () => {
	const inhalt = document.querySelector( '.dcw-toc details' ), breit = matchMedia( '(min-width:60rem)' );
	if ( ! inhalt ) return;
	const stelle = () => { inhalt.open = breit.matches; };
	stelle();
	breit.addEventListener( 'change', stelle );
} )();
