/* Quiz: eine Frage nach der anderen, der Spielstand zählt mit. Er hängt am Eintrag im Verlauf des Browsers: Wer eine Geschichte liest und zurückgeht, macht da weiter. */
( () => {
	const q = document.querySelector( '.quiz' );
	if ( ! q ) return;
	const fragen = [ ...q.querySelectorAll( '.frage' ) ], stand = q.querySelector( '.quiz__stand' ), tafel = stand.querySelector( '.tore' );
	const weiter = q.querySelector( '.quiz__weiter' ), knopf = weiter.querySelector( 'button' ), ende = q.querySelector( '.quiz__ende' ), meldung = ende.querySelector( '[role="status"]' );
	const ruhig = matchMedia( '(prefers-reduced-motion:reduce)' ).matches;
	/* Wer die Farben nicht sieht, hört am Knopf, ob es stimmte und was dahintersteckt. */
	const auskunft = document.createElement( 'p' );
	auskunft.id = 'quiz-auskunft';
	auskunft.hidden = true;
	weiter.append( auskunft );
	knopf.setAttribute( 'aria-describedby', auskunft.id );
	let nr = 0, tore = [ 0, 0 ], folge = [];

	const zaehle = () => {
		tafel.textContent = tore.join( ':' );
		if ( ! ruhig ) tafel.animate?.( [ { transform: 'translateY(25%)', opacity: 0 }, { transform: 'none', opacity: 1 } ], { duration: 260, easing: 'cubic-bezier(.2,.8,.2,1)' } );
	};
	const merken = ( n ) => history.replaceState( { ...history.state, quiz: n ? { nr: n, tore, folge } : null }, '' );
	const zeige = ( n, fokus ) => {
		nr = n;
		fragen.forEach( ( f, i ) => { f.hidden = i !== n; } );
		weiter.hidden = true;
		ende.hidden = true;
		if ( fokus ) {
			fragen[ n ].querySelector( 'h2' ).focus( { preventScroll: true } );
			if ( q.getBoundingClientRect().top < 0 ) q.scrollIntoView( { behavior: ruhig ? 'auto' : 'smooth' } );
		}
	};
	const schluss = () => {
		const [ wir, die ] = tore, h = ende.querySelector( 'h2' );
		fragen.forEach( ( f ) => { f.hidden = true; } );
		weiter.hidden = true;
		h.textContent = wir > die ? `${ wir }:${ die } gewonnen` : wir === die ? `${ wir }:${ die }, unentschieden` : `${ wir }:${ die } verloren`;
		ende.querySelector( 'p' ).textContent = ! die ? 'Kein Gegentor. Du warst dabei, oder?' : wir > die ? 'Auswärtssieg in der Kull.' : wir === die ? 'Ein Punkt in der Kull. Das ist nicht jedem gelungen.' : 'In der Kull haben schon ganz andere verloren. In den Geschichten steht alles, was du für das Rückspiel brauchst.';
		ende.hidden = false;
		h.focus( { preventScroll: true } );
	};
	const neu = ( mischen ) => {
		tore = [ 0, 0 ];
		folge = [];
		tafel.textContent = '0:0';
		meldung.textContent = '';
		fragen.forEach( ( f ) => {
			f.classList.remove( 'ist-beantwortet' );
			f.querySelector( 'details' ).open = false;
			f.querySelectorAll( 'button' ).forEach( ( b ) => { b.disabled = false; b.className = ''; } );
			if ( ! mischen ) return; // Beim ersten Mal hat der Server gemischt.
			const ul = f.querySelector( '.frage__antworten' );
			ul.append( ...[ ...ul.children ].map( ( li ) => [ Math.random(), li ] ).sort( ( a, b ) => a[ 0 ] - b[ 0 ] ).map( ( [ , li ] ) => li ) );
		} );
	};

	q.addEventListener( 'click', ( e ) => {
		const b = e.target.closest( '.frage__antworten button' );
		if ( ! b || b.disabled ) return;
		const f = fragen[ nr ], gut = 'richtig' in b.dataset;
		f.querySelectorAll( '.frage__antworten button' ).forEach( ( k ) => { k.disabled = true; if ( 'richtig' in k.dataset ) k.className = 'ist-richtig'; } );
		if ( ! gut ) b.className = 'ist-falsch';
		f.classList.add( 'ist-beantwortet' );
		f.querySelector( 'details' ).open = true;
		tore[ gut ? 0 : 1 ]++;
		folge.push( gut );
		merken( nr + 1 );
		zaehle();
		auskunft.textContent = `${ gut ? 'Richtig' : 'Falsch, richtig ist' }: ${ f.querySelector( 'details p' ).firstChild.textContent } ${ f.querySelector( 'details p' ).childNodes[ 1 ].textContent.trim() } Es steht ${ tore.join( ':' ) }.`;
		knopf.textContent = nr + 1 < fragen.length ? 'Nächste Frage' : 'Zum Endstand';
		weiter.hidden = false;
		knopf.focus( { preventScroll: true } );
		scrollTo( { top: scrollY, behavior: 'instant' } ); // Wer schnell antwortet, unterbricht das Rollen zur neuen Frage. Sonst rollt es den Knopf wieder aus dem Bild.
		if ( weiter.getBoundingClientRect().bottom > innerHeight ) weiter.scrollIntoView( { block: 'end', behavior: ruhig ? 'auto' : 'smooth' } );
	} );
	knopf.addEventListener( 'click', () => { if ( nr + 1 < fragen.length ) zeige( nr + 1, true ); else schluss(); } );
	ende.querySelector( '[data-nochmal]' ).addEventListener( 'click', () => { neu( true ); merken( 0 ); zeige( 0, true ); } );
	ende.querySelector( '[data-teilen]' ).addEventListener( 'click', async () => {
		const text = `${ ende.querySelector( 'h2' ).textContent } im Kull-Quiz. Und du?`, url = location.href.split( '#' )[ 0 ];
		if ( await window.dctBild?.( {
			ueber: 'Mein Ergebnis im Quiz zur Kull', zahl: tore.join( ':' ), satz: ende.querySelector( 'p' ).textContent, text, datei: 'kull-quiz', grafikHoehe: 100,
			grafik: ( c, b, h, f ) => folge.forEach( ( gut, i ) => {
				const w = Math.min( 100, b / folge.length - 10 ), x = i * ( w + 10 ), y = h - w;
				c.lineWidth = 6; c.strokeStyle = f.DUMPF; c.fillStyle = f.GRUEN;
				if ( gut ) c.fillRect( x, y, w, w ); else c.strokeRect( x + 3, y + 3, w - 6, w - 6 );
				c.fillStyle = gut ? f.SCHWARZ : f.MATT; c.font = `900 ${ w * .6 }px Sofia`; c.textAlign = 'center'; c.fillText( i + 1, x + w / 2, y + w * .7 ); c.textAlign = 'left';
			} ),
		} ) ) return;
		if ( navigator.share ) navigator.share( { title: document.title, text, url } ).catch( () => {} );
		else navigator.clipboard?.writeText( text + ' ' + url ).then( () => { meldung.textContent = 'Kopiert.'; }, () => { meldung.textContent = url; } );
	} );
	q.classList.add( 'ist-bereit' );
	stand.hidden = false;
	neu();
	const alt = history.state?.quiz;
	if ( alt && alt.nr <= fragen.length ) {
		( { tore, folge } = alt );
		tafel.textContent = tore.join( ':' );
		if ( alt.nr < fragen.length ) zeige( alt.nr ); else schluss();
	} else zeige( 0 );
} )();
