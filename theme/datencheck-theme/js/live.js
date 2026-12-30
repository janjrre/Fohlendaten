/* Spielstand: fragt während des Spiels einmal je Minute die eigene Website, solange die Seite zu sehen ist. */
( () => {
	const feld = document.querySelector( '[data-live]' );
	if ( ! feld ) return;
	const start = feld.dataset.live * 1000;
	let uhr = 0, zuletzt = 0, fertig = false;
	const plane = ( warten ) => { clearTimeout( uhr ); if ( ! fertig ) uhr = setTimeout( frage, warten ); };
	const frage = async () => {
		if ( Date.now() < start ) return plane( Math.min( start - Date.now() + 5000 + Math.random() * 15000, 36e5 ) );
		if ( document.hidden ) return;
		zuletzt = Date.now();
		try {
			const antwort = await fetch( window.dctLive, { credentials: 'same-origin' } );
			if ( ! antwort.ok ) throw new Error( antwort.status );
			const d = await antwort.json();
			if ( d.html && d.html !== feld.dataset.alt ) { feld.innerHTML = d.html; feld.dataset.alt = d.html; const titel = document.querySelector( '[data-live-titel]' ); if ( titel ) titel.textContent = d.titel; }
			fertig = d.ende;
		} catch ( e ) { /* Beim nächsten Mal klappt es vielleicht wieder. */ }
		plane( 60000 + Math.random() * 10000 );
	};
	document.addEventListener( 'visibilitychange', () => { if ( ! document.hidden && Date.now() - zuletzt > 50000 ) frage(); } );
	frage();
} )();
