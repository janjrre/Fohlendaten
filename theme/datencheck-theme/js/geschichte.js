/* Zwei Aufnahmen derselben Stelle übereinander, der Regler deckt die ältere auf. */
document.querySelectorAll( '[data-vergleich]' ).forEach( ( f ) => {
	const r = f.querySelector( 'input' ), feld = f.querySelector( '.vergleich__feld' );
	const setze = () => feld.style.setProperty( '--x', r.value + '%' );
	const nach = ( e ) => {
		const k = feld.getBoundingClientRect();
		r.value = ( e.clientX - k.left ) / k.width * 100;
		setze();
	};
	let start = null, zieht = false;
	r.hidden = false;
	f.classList.add( 'laeuft' );
	r.addEventListener( 'input', setze );
	/* Mit dem Finger erst nach waagerechter Bewegung schieben, damit die Seite normal scrollt. */
	feld.addEventListener( 'pointerdown', ( e ) => {
		if ( e.button ) return;
		start = [ e.clientX, e.clientY ];
		zieht = e.pointerType === 'mouse';
		if ( zieht ) {
			e.preventDefault();
			feld.setPointerCapture( e.pointerId );
			r.focus( { preventScroll: true, focusVisible: false } );
			nach( e );
		}
	} );
	feld.addEventListener( 'pointermove', ( e ) => {
		if ( ! start ) return;
		if ( ! zieht ) {
			const quer = Math.abs( e.clientX - start[0] ), hoch = Math.abs( e.clientY - start[1] );
			if ( hoch > 8 && hoch > quer ) {
				start = null;
				return;
			}
			if ( quer > 8 && quer > 1.5 * hoch ) {
				zieht = true;
				feld.setPointerCapture( e.pointerId );
			}
		}
		if ( zieht ) nach( e );
	} );
	feld.addEventListener( 'pointerup', ( e ) => {
		if ( start && ! zieht ) nach( e );
		start = null;
	} );
	feld.addEventListener( 'pointercancel', () => { start = null; } );
	setze();
} );
( () => {
	/* Der Spielstand oben folgt dem Text. */
	const teile = [ ...document.querySelectorAll( '[data-stand]' ) ], tore = document.querySelector( '[data-tore]' ), ort = document.querySelector( '[data-ort]' );
	if ( ! tore ) return;
	if ( ! teile.length ) {
		document.querySelector( '.stand' ).remove();
		return;
	}
	const anfang = ort.textContent, ruhig = matchMedia( '(prefers-reduced-motion:reduce)' ).matches;
	let jetzt, offen = false;
	const lies = () => {
		offen = false;
		/* Stehen zwei Tore dicht hintereinander im Text, rückt das zweite ein Stück nach unten, sonst sieht man das erste nie. */
		let k = null, davor = -Infinity;
		for ( const t of teile ) {
			davor = Math.max( t.getBoundingClientRect().top, davor + 90 );
			if ( davor < innerHeight * .4 ) k = t;
		}
		if ( k === jetzt ) return;
		jetzt = k;
		const neu = k ? k.dataset.stand : '–'; /* Vor dem ersten Tor noch kein Stand, ein 0:0 sähe aus wie das Endergebnis. */
		ort.textContent = k?.dataset.wo || anfang;
		tore.classList.toggle( 'ist-weg', !! k && 'weg' in k.dataset );
		tore.classList.toggle( 'ist-leer', ! k );
		if ( neu !== tore.textContent ) {
			tore.textContent = neu;
			if ( ! ruhig ) tore.animate?.( [ { transform: 'translateY(45%)', opacity: 0 }, { transform: 'none', opacity: 1 } ], { duration: 260, easing: 'cubic-bezier(.2,.8,.2,1)' } );
		}
	};
	const bald = () => { if ( ! offen ) { offen = true; requestAnimationFrame( lies ); } };
	addEventListener( 'scroll', bald, { passive: true } );
	addEventListener( 'resize', bald );
	lies();
} )();
