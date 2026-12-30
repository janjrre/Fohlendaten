/* Saison-Seite: eine frühere Spielzeit zum Vergleich auswählen. */
( () => {
	const wahl = document.querySelector( '#damals-jahr' );
	if ( ! wahl ) return;
	const teil = wahl.closest( '.damals' ), ende = teil.querySelector( '.kurve-ende' ), hoch = +teil.querySelector( '.damals__bild' ).dataset.hoch;
	const zeige = () => {
		const o = wahl.selectedOptions[ 0 ];
		teil.querySelectorAll( '.alt' ).forEach( ( p ) => p.classList.toggle( 'ist-gewaehlt', p.dataset.jahr === o.value ) );
		const linie = teil.querySelector( '.ist-gewaehlt' );
		linie.parentNode.append( linie );
		ende.style.bottom = o.dataset.ende / hoch * 100 + '%';
		ende.querySelector( 'b' ).textContent = o.dataset.ende;
		ende.querySelector( 'span' ).textContent = o.text.split( ',' )[ 0 ];
		teil.querySelector( '.damals__satz' ).textContent = o.dataset.satz;
	};
	wahl.addEventListener( 'change', zeige );
	zeige();
} )();
