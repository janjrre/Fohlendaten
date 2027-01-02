/* Menü mit Escape oder einem Klick daneben schließen, Hinweis an Tabellen, die breiter sind als der Bildschirm. */
/* Safari lässt nur hundert neue Adressen in zehn Sekunden zu und wirft sonst einen Fehler. Wer einen Regler lange zieht, käme darüber: Dann gilt die letzte Adresse ein paar Sekunden später. */
( () => {
	const setze = history.replaceState.bind( history );
	let spaeter = 0;
	history.replaceState = ( ...was ) => {
		clearTimeout( spaeter );
		try {
			setze( ...was );
		} catch {
			spaeter = setTimeout( () => history.replaceState( ...was ), 3000 );
		}
	};
} )();
( () => {
	/* Die Vorschläge zur Suche lädt erst, wer ins Suchfeld geht. */
	const hier = document.currentScript?.src, hole = ( e ) => {
		if ( ! hier || ! e.target.closest?.( '[data-vorschlag]' ) ) return;
		removeEventListener( 'focusin', hole );
		document.head.append( Object.assign( document.createElement( 'script' ), { src: hier.replace( '/seite.js', '/suche.js' ) } ) );
	};
	addEventListener( 'focusin', hole );
	const menue = document.querySelector( '.menue' );
	if ( menue ) {
		const knopf = menue.querySelector( 'summary' );
		addEventListener( 'keydown', ( e ) => {
			if ( e.key === 'Escape' && menue.open ) {
				menue.open = false;
				knopf.focus();
			}
		} );
		/* Ein Tipp daneben schließt das Menü. Auf dem Handy liegt es über der Seite, da darf der Tipp nicht zugleich den Link darunter öffnen. */
		let offen = false; /* Beim Loslassen ist das Menü oft schon zu, weil der Fokus gewandert ist. Deshalb zählt der Stand beim Drücken. */
		addEventListener( 'pointerdown', () => { offen = menue.open; }, true );
		addEventListener( 'click', ( e ) => {
			const war = menue.open || ( offen && e.detail > 0 );
			offen = false;
			if ( ! war || menue.contains( e.target ) ) return;
			menue.open = false;
			if ( ! e.target.closest( '.kopf' ) && matchMedia( '(max-width: 59.99rem)' ).matches ) { e.preventDefault(); e.stopPropagation(); }
		}, true );
		menue.addEventListener( 'focusout', ( e ) => { if ( e.relatedTarget && ! menue.contains( e.relatedTarget ) ) menue.open = false; } );
	}
	/* Auf breiten Schirmen steckt hinter dem Knopf nur die Suche, dann kann man gleich lostippen. */
	menue?.addEventListener( 'toggle', () => {
		if ( menue.open && matchMedia( '(min-width: 60rem)' ).matches ) menue.querySelector( 'input[type="search"]' )?.focus();
	} );
	/* Die Kopfzeile kommt wieder, sobald jemand ein Stück nach oben scrollt. In den Geschichten rückt der Spielstand dann eine Zeile tiefer. */
	const kopf = document.querySelector( '.kopf' );
	if ( kopf ) {
		let vorher = scrollY, strecke = 0;
		addEventListener( 'scroll', () => {
			const schritt = scrollY - vorher;
			vorher = scrollY;
			strecke = schritt * strecke > 0 ? strecke + schritt : schritt;
			if ( strecke > 12 && ! menue?.open ) kopf.classList.remove( 'ist-da' );
			else if ( strecke < -60 ) kopf.classList.add( 'ist-da' );
		}, { passive: true } );
	}
	/* Der Zeitstrahl ist auf dem Handy breiter als der Schirm. Die Geschichte, die man gerade liest, steht darin in der Mitte. */
	const jahr = document.querySelector( '.strahl [aria-current]' ), strahl = jahr?.closest( '.strahl' );
	if ( strahl ) strahl.scrollLeft += jahr.getBoundingClientRect().left + jahr.offsetWidth / 2 - strahl.getBoundingClientRect().left - strahl.clientWidth / 2;
	/* Wer oben auf einen Namen tippt, sieht unten auch die Gründe und Quellen. Wer aus dem Kalender oder von der Messlatte kommt, findet seine Saison aufgeklappt. */
	const auf = () => { const e = location.hash.length > 1 && document.getElementById( decodeURIComponent( location.hash.slice( 1 ) ) ), d = e && ( e.matches( 'details.zweite__saison' ) ? e : e.matches( '.geruecht' ) && e.querySelector( 'details' ) ); if ( d ) d.open = true; };
	if ( document.querySelector( '.geruecht details, details.zweite__saison' ) ) { addEventListener( 'hashchange', auf ); auf(); }
	/* Firefox und Safari bis 18 lassen am Ende eines Absatzes gern ein kurzes Wort allein stehen, text-wrap: pretty hilft dort nicht. Deshalb bleiben die letzten beiden Wörter zusammen, wo die Zeile dafür breit genug ist. Safari bis 17.4 kennt auch text-wrap: balance nicht, dort gilt das ebenso für Überschriften. */
	const binde = ( wahl, muster, zeichen, breite ) => [ ...document.querySelectorAll( wahl ) ].map( ( e ) => {
		let n = e.lastChild;
		while ( n && n.nodeType === 1 && n.childNodes.length ) n = n.lastChild;
		const paar = n?.nodeType === 3 && n.parentNode.textContent.trim().length >= zeichen && n.data.match( muster );
		return paar && ( e.clientWidth || e.parentNode.clientWidth ) >= breite( paar[ 0 ].trim().length ) * parseFloat( getComputedStyle( e ).fontSize ) ? n : 0;
	} ).forEach( ( n ) => { if ( n ) n.data = n.data.replace( muster, '$1\u00a0$2' ); } );
	binde( 'main :is(p, li, dd, figcaption, small, .pfeil)', /(\s\S{1,12}) (\S{1,7}\s*)$/, 30, () => 14 );
	if ( ! CSS.supports( 'text-wrap', 'balance' ) ) binde( 'main :is(h1, h2, h3, h4)', /(\s\S{1,12}) (\S{1,11}\s*)$/, 12, ( n ) => n / 2 );
	const tabellen = document.querySelectorAll( '.wp-block-table, .rolle' );
	const pruefe = () => tabellen.forEach( ( t ) => {
		// Erst rückt die Tabelle zusammen. Reicht das nicht, lässt sie sich schieben.
		const zuviel = () => t.scrollWidth - t.clientWidth;
		t.classList.remove( 'ist-eng', 'ist-breit' );
		if ( zuviel() > 0 ) t.classList.add( 'ist-eng' );
		const breit = t.classList.toggle( 'ist-breit', zuviel() > 4 ), name = t.querySelector( 'table' )?.getAttribute( 'aria-labelledby' );
		// Nur wer schieben muss, braucht hier einen Halt für die Tabtaste.
		if ( ! breit ) return [ 'tabindex', 'role', 'aria-label', 'aria-labelledby' ].forEach( ( a ) => t.removeAttribute( a ) );
		t.tabIndex = 0;
		// Eine figure mit Bildunterschrift hat ihre Rolle schon.
		if ( ! t.querySelector( 'figcaption' ) ) t.setAttribute( 'role', 'group' );
		if ( name ) t.setAttribute( 'aria-labelledby', name ); else t.setAttribute( 'aria-label', 'Tabelle, lässt sich seitlich schieben' );
	} );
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
	/* Teilen über das Menü des Geräts, sonst kommt der Link in die Zwischenablage. Es läuft kein fremdes Skript mit. */
	const teilen = document.querySelector( '.teilen button' ), meldung = document.querySelector( '.teilen span' );
	if ( teilen && ( navigator.share || navigator.clipboard ) ) {
		const link = document.querySelector( 'link[rel="canonical"]' )?.href || location.href.split( '#' )[ 0 ];
		if ( ! navigator.share ) teilen.textContent = 'Link kopieren';
		teilen.hidden = false;
		teilen.addEventListener( 'click', () => {
			if ( navigator.share ) navigator.share( { title: document.title, url: link } ).catch( () => {} );
			else navigator.clipboard.writeText( link ).then( () => { meldung.textContent = 'Link kopiert.'; }, () => { meldung.textContent = link; } );
		} );
	}
	/* Wer das Rätsel des Tages schon angefangen hat, sieht auf der Startseite, wie es steht. */
	const raetsel = document.querySelector( '[data-raetsel-nr]' );
	if ( raetsel ) {
		let s = {};
		try { s = JSON.parse( localStorage.getItem( 'fd-raetsel' ) ) || {}; } catch ( e ) { /* Ohne Speicher bleibt der Text, wie er ist. */ }
		const nr = +raetsel.dataset.raetselNr, text = raetsel.querySelector( '[data-raetsel-text]' ), los = raetsel.querySelector( '.knopf' ), n = s.tipps?.length || 0;
		const folge = s.serie > 1 ? `${ s.serie } Tage in Folge.` : '';
		if ( s.zuletzt === nr ) {
			const gesicht = raetsel.hasAttribute( 'data-gesicht' ) && s.bild?.nr !== nr, offen = gesicht || s.wer?.nr !== nr, rest = gesicht ? 'Das Gesicht suchst du noch.' : offen ? 'Den Torjäger suchst du noch.' : 'Morgen kommt das nächste.';
			text.textContent = s.serie ? `Heute gelöst, ${ n === 1 ? 'gleich im ersten Versuch' : `mit ${ n } Versuchen` }. ${ folge } ${ rest }` : `Heute hat es nicht geklappt. ${ rest }`;
			los.textContent = gesicht ? 'Gesicht erkennen' : offen ? 'Torjäger erraten' : 'Lösung ansehen';
			if ( offen ) los.href += gesicht ? '#gesicht' : '#torjaeger';
		} else if ( s.nr === nr && n ) {
			text.textContent = n === 3 ? 'Einen Versuch hast du noch.' : `Du hast noch ${ 4 - n === 2 ? 'zwei' : 'drei' } Versuche.`;
			los.textContent = 'Weiterraten';
		} else if ( s.zuletzt === nr - 1 && folge ) {
			text.textContent = `Bisher gelöst: ${ folge } Heute wieder?`;
		}
	}
	/* Wer über eine Grafik hinwegscrollt, soll ihren Regler nicht verstellen: Übernimmt der Browser den Finger, gilt wieder der alte Wert. */
	let griff = null;
	addEventListener( 'pointerdown', ( e ) => { griff = e.pointerType === 'touch' && e.target.matches?.( 'input[type="range"]' ) ? [ e.target, e.target.value ] : null; }, true );
	addEventListener( 'pointercancel', () => {
		if ( ! griff ) return;
		const [ regler, wert ] = griff;
		griff = null;
		setTimeout( () => { if ( regler.value !== wert ) { regler.value = wert; [ 'input', 'change' ].forEach( ( a ) => regler.dispatchEvent( new Event( a, { bubbles: true } ) ) ); } } );
	}, true );
	/* „Doch nicht antworten“ verschwindet beim Antippen. Der Fokus geht zurück zu dem „Antworten“, das das Formular geholt hat. */
	let geholt = null;
	document.addEventListener( 'click', ( e ) => {
		const holen = e.target.closest?.( '.comment-reply-link' );
		if ( holen ) geholt = holen;
		else if ( geholt && e.target.closest?.( '#cancel-comment-reply-link' ) ) setTimeout( () => geholt.focus() );
	} );
	/* Nach dem Aufklappen soll der Fokus nicht verloren gehen. */
	const neu = document.querySelector( '.kommentare__neu' );
	if ( neu ) {
		let selbst = false;
		document.querySelectorAll( 'a[href="#kommentare"]' ).forEach( ( a ) => a.addEventListener( 'click', () => {
			neu.open = true;
			/* Firefox springt erst nach dem Aufklappen zur Sprungmarke und nimmt dem Feld dabei den Fokus wieder weg. */
			setTimeout( () => neu.querySelector( 'textarea' )?.focus( { preventScroll: true } ), 80 );
		} ) );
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
