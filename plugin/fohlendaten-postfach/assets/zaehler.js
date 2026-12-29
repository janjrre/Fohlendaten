/* Holt die Zahl ungelesener Mails, wenn der gemerkte Stand älter als fünf Minuten ist. */
( function () {
	const marke = document.getElementById( 'fdp-zaehler' );
	if ( ! marke || ! window.fdpZaehler ) {
		return;
	}
	fetch( fdpZaehler.url, {
		method: 'POST',
		credentials: 'same-origin',
		body: new URLSearchParams( { action: 'fdp_zaehlen', pruef: fdpZaehler.pruef } ),
	} )
		.then( ( r ) => r.json() )
		.then( ( r ) => {
			if ( r.success ) {
				marke.className = 'awaiting-mod count-' + r.data;
				marke.firstElementChild.textContent = r.data;
			}
		} )
		.catch( () => {} );
} )();
