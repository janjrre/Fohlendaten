/* Pokal: Regler über den Säulen, daneben die Spielzeit. Was dort steht, kommt aus der Liste „Jahr für Jahr“. */
( () => {
	const feld = document.querySelector( '.jahre' ), regler = feld?.querySelector( 'input' );
	const auf = () => { const d = /^#[gd]-/.test( location.hash ) && document.getElementById( location.hash.slice( 1 ) ); if ( d ) { d.parentElement.closest( 'details' ).open = true; d.open = true; d.scrollIntoView(); } };
	addEventListener( 'hashchange', auf );
	auf();
	if ( ! regler ) return;
	const $ = ( s ) => feld.querySelector( s ), jahre = [ ...document.querySelectorAll( '.jahrfuerjahr li' ) ].sort( ( a, b ) => a.dataset.jahr - b.dataset.jahr ), saeulen = [ ...feld.querySelectorAll( '.jahre__saeulen i' ) ], zahlen = [ ...feld.querySelectorAll( '.jahre__saeulen small' ) ];
	// Jahrzehnte, die das weiße Schild halb verdecken würde, verschwinden solange ganz.
	const platz = () => { const da = $( '.jahre__da' ).getBoundingClientRect(); zahlen.forEach( ( z ) => { const r = z.getBoundingClientRect(); z.style.visibility = r.right > da.left - 5 && r.left < da.right + 5 ? 'hidden' : ''; } ); };
	const zeige = () => {
		const i = +regler.value, [ dfb, europa ] = jahre[ i ].querySelectorAll( 'div' ), name = jahre[ i ].querySelector( 'h3' ).textContent, link = jahre[ i ].querySelector( 'h3 a' ), weiter = $( '[data-link]' );
		feld.style.setProperty( '--i', i );
		saeulen.forEach( ( s, n ) => s.classList.toggle( 'ist-da', n === i ) );
		$( '[data-jahr]' ).textContent = $( '.jahre__da' ).textContent = name;
		$( '[data-dfb]' ).innerHTML = dfb.querySelector( 'p' ).innerHTML;
		$( '[data-wett]' ).textContent = europa ? europa.querySelector( 'small' ).textContent : 'Europa';
		$( '[data-europa]' ).innerHTML = europa ? europa.querySelector( 'p' ).innerHTML : 'Nicht dabei';
		if ( weiter ) { weiter.hidden = ! link; if ( link ) weiter.href = link.href; }
		platz();
		regler.setAttribute( 'aria-valuetext', `${ name }. DFB-Pokal: ${ dfb.querySelector( 'p' ).textContent }. ${ europa ? `${ europa.querySelector( 'small' ).textContent }: ${ europa.querySelector( 'p' ).textContent }` : 'In Europa nicht dabei' }.` );
	};
	regler.hidden = false;
	regler.addEventListener( 'input', zeige );
	addEventListener( 'resize', platz );
	regler.addEventListener( 'pointermove', ( e ) => {
		if ( e.pointerType !== 'mouse' || e.buttons ) return;
		const r = regler.getBoundingClientRect(), i = Math.min( jahre.length - 1, Math.max( 0, Math.floor( ( e.clientX - r.left ) / r.width * jahre.length ) ) );
		if ( i !== +regler.value ) { regler.value = i; zeige(); }
	} );
	zeige();
} )();
