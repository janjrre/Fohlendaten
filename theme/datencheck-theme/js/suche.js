/* Vorschläge beim Tippen. Die Liste aller Seiten kommt einmal vom Server, gesucht wird hier im Browser: Was jemand tippt, geht erst mit „Suchen“ hinaus und wird nirgends gespeichert. Nachgeladen werden nur die kleinen Porträts der Vorschläge, von der eigenen Website. */
( () => {
	const SONDER = { ß: 'ss', æ: 'ae', œ: 'oe', ø: 'o', ł: 'l', đ: 'd', ı: 'i' }, UMLAUT = { ä: 'ae', ö: 'oe', ü: 'ue', ø: 'oe' };
	const kurz = ( s ) => s.toLowerCase().normalize( 'NFD' ).replace( /[\u0300-\u036f’'`´]/g, '' ).replace( /[ßæœøłđı]/g, ( z ) => SONDER[ z ] );
	const lang = ( s ) => kurz( s.toLowerCase().normalize( 'NFC' ).replace( /[äöüø]/g, ( z ) => UMLAUT[ z ] ) );
	const worte = ( s ) => [ ...s.normalize( 'NFC' ).matchAll( /[\p{L}\p{N}’'`´]+/gu ) ].map( ( t ) => ( { text: t[ 0 ], ab: t.index, kurz: kurz( t[ 0 ] ), lang: lang( t[ 0 ] ) } ) );
	const eben = ( s ) => worte( s ).map( ( w ) => w.lang ).join( ' ' );
	const faengt = ( w, q ) => w.lang.startsWith( q.lang ) || w.kurz.startsWith( q.kurz );
	const gleich = ( w, q ) => w.lang === q.lang || w.kurz === q.kurz;
	/* So viele Buchstaben liegen zwischen dem Getippten und dem nächstbesten Wortanfang. */
	const abstand = ( q, w ) => {
		let zeile = [ ...Array( w.length + 1 ).keys() ];
		for ( let i = 1; i <= q.length; i++ ) {
			const neu = [ i ];
			for ( let j = 1; j <= w.length; j++ ) neu[ j ] = Math.min( zeile[ j ] + 1, neu[ j - 1 ] + 1, zeile[ j - 1 ] + ( q[ i - 1 ] !== w[ j - 1 ] ) );
			zeile = neu;
		}
		return Math.min( ...zeile );
	};
	let liste = null, nachweis = '', wartet = null;
	const lade = ( adresse ) => wartet ??= fetch( adresse, { credentials: 'same-origin' } ).then( ( a ) => { if ( ! a.ok ) throw new Error( a.status ); return a.json(); } ).then( ( d ) => {
		nachweis = d.nachweis;
		liste = d.zeilen.map( ( [ art, name, zusatz, url, bild, mehr, gewicht, zahl ] ) => {
			const w = worte( name );
			/* „eng“ ist der Name ohne Lücken, von jedem Wort an: So finden „terstegen“ und „Del Haye“ ihr Ziel. */
			const namen = [ name, ...mehr.split( ';' ) ].map( eben );
			/* „Eintracht“ ist auch der Anfang von „SG Eintracht Frankfurt“: Bei Vereinen zählt jeder Name von jedem Wort an. */
			return { art, name, zusatz, url, bild, zahl, w, mehr: worte( mehr ), ganz: art === 'v' ? namen.flatMap( ( n ) => n.split( ' ' ).map( ( _, i, t ) => t.slice( i ).join( ' ' ) ) ) : namen, eng: w.map( ( _, i ) => w.slice( i ).map( ( x ) => x.kurz ).join( '' ) ), anteil: 90 * gewicht / ( gewicht + 150 ) };
		} );
	} ).catch( () => { wartet = null; } );
	const wert = ( z, q, ganz ) => {
		let summe = 0;
		/* „Borussia“ allein meint hier niemand anderen als Gladbach. */
		if ( ganz.length > 4 && 'borussia'.startsWith( ganz ) && ( z.art === 'v' || /^borussia [^m]/.test( z.ganz[ 0 ] ) ) ) return 0;
		for ( const teil of q ) {
			let best = 0;
			z.w.forEach( ( w, i ) => { if ( faengt( w, teil ) ) best = Math.max( best, ( i === z.w.length - 1 ? 5 : i ? 3 : 4 ) + 2 * gleich( w, teil ) ); } );
			if ( ! best ) z.mehr.forEach( ( w ) => { if ( faengt( w, teil ) ) { const voll = z.art === 'v' && w.kurz.length > 4; best = Math.max( best, gleich( w, teil ) ? ( voll ? 6 : 3.5 ) : voll ? 3 : 1 ); } } );
			if ( ! best ) { const eng = q.map( ( t ) => t.kurz ).join( '' ); return eng.length > 4 && z.eng.some( ( t ) => t.startsWith( eng ) ) ? 250 + z.anteil : 0; }
			summe += best;
		}
		return summe / q.length * 100 + 150 * z.ganz.some( ( n ) => n.startsWith( ganz ) ) + 200 * z.ganz.includes( ganz ) + z.anteil;
	};
	const fast = ( z, q ) => {
		let summe = 0;
		if ( ! q.some( ( t ) => t.kurz.length > 3 ) ) return 0;
		for ( const teil of q ) {
			/* „ter“ und „VfL“ müssen stimmen, vertippen darf man sich nur in den langen Wörtern. */
			if ( [ ...z.w, ...z.mehr ].some( ( w ) => faengt( w, teil ) ) ) continue;
			if ( teil.kurz.length < 4 ) return 0;
			/* Beim Nachnamen zählt jeder falsche Buchstabe etwas weniger als beim Vornamen. */
			const d = Math.min( ...z.w.map( ( w, i ) => w.kurz[ 0 ] === teil.kurz[ 0 ] && w.kurz.length > 2 ? abstand( teil.kurz, w.kurz ) + ( i < z.w.length - 1 ? .8 : 0 ) : 9 ) );
			if ( d > ( teil.kurz.length > 6 ? 2.8 : 1.8 ) ) return 0;
			summe += d;
		}
		return 300 - 100 * summe + z.anteil;
	};
	const suche = ( frage, anzahl ) => {
		const q = worte( frage ), ganz = eben( frage );
		if ( ! liste || ! q.length ) return { da: [], q };
		const beste = ( rechne ) => liste.map( ( z ) => [ rechne( z ), z ] ).filter( ( t ) => t[ 0 ] > 0 ).sort( ( a, b ) => b[ 0 ] - a[ 0 ] ).slice( 0, anzahl ).map( ( t ) => t[ 1 ] );
		const da = beste( ( z ) => wert( z, q, ganz ) );
		return da.length ? { da, q } : { da: beste( ( z ) => fast( z, q ) ), q, fast: true };
	};
	const baue = ( art, klasse, text ) => { const e = document.createElement( art ); if ( klasse ) e.className = klasse; if ( text ) e.textContent = text; return e; };
	/* Getipptes mager, der Rest fett: Was noch fehlt, fällt so zuerst auf. */
	const zeige = ( z, q ) => {
		const name = baue( 'b' ), text = z.name.normalize( 'NFC' );
		let bis = 0;
		z.w.forEach( ( w ) => {
			const teil = q.filter( ( t ) => faengt( w, t ) ).sort( ( a, b ) => b.kurz.length - a.kurz.length )[ 0 ];
			if ( ! teil ) return;
			let n = 1;
			while ( n < w.text.length && lang( w.text.slice( 0, n ) ).length < teil.lang.length && kurz( w.text.slice( 0, n ) ).length < teil.kurz.length ) n++;
			name.append( text.slice( bis, w.ab ), baue( 'i', '', text.slice( w.ab, w.ab + n ) ) );
			bis = w.ab + n;
		} );
		name.append( text.slice( bis ) );
		return name;
	};
	document.querySelectorAll( 'form[data-vorschlag]' ).forEach( ( form ) => {
		const feld = form.querySelector( 'input[type="search"]' ), kasten = baue( 'div', 'vorschlaege' ), ansage = baue( 'p', 'screen-reader-text' ), rahmen = form.closest( '.menue__inhalt' );
		let uhr = 0;
		kasten.hidden = true;
		kasten.setAttribute( 'role', 'group' );
		kasten.setAttribute( 'aria-label', 'Vorschläge' );
		ansage.setAttribute( 'role', 'status' );
		feld.autocomplete = 'off';
		form.append( kasten, ansage );
		const sage = ( text ) => { clearTimeout( uhr ); uhr = setTimeout( () => { ansage.textContent = text; }, 700 ); };
		const zu = () => { if ( kasten.hidden ) return; kasten.hidden = true; rahmen?.classList.remove( 'sucht' ); sage( '' ); };
		const auf = () => {
			const { da, q, fast: nah } = suche( feld.value, matchMedia( '(min-width: 60rem) and (min-height: 45rem)' ).matches ? 7 : 5 );
			/* Passt nichts, bleibt der Weg zur ganzen Suche stehen. Im Menü spränge das Feld sonst beim Tippen zurück nach unten. */
			if ( ! feld.value.trim() ) { zu(); return; }
			const ul = baue( 'ul' );
			da.forEach( ( z ) => {
				const li = baue( 'li' ), a = baue( 'a', 'vorschlag ist-' + z.art ), k = z.bild ? baue( 'img', 'vorschlag__bild' ) : baue( 'span', 'vorschlag__bild', z.zahl || ( /[gtv]/.test( z.art ) ? z.w[ z.art === 'v' ? 0 : z.w.length - 1 ].text[ 0 ].toUpperCase() : '' ) );
				if ( z.bild ) Object.assign( k, { src: z.bild, alt: '', width: 160, height: 160, decoding: 'async' } ); else k.setAttribute( 'aria-hidden', 'true' );
				const text = baue( 'span', 'vorschlag__text' );
				text.append( zeige( z, nah ? [] : q ), ' ', baue( 'span', '', z.zusatz ) );
				a.href = z.url;
				a.append( k, text );
				li.append( a );
				ul.append( li );
			} );
			const li = baue( 'li' ), alle = baue( 'a', 'vorschlaege__alle', 'Alles zu „' + feld.value.trim() + '“ suchen' );
			alle.href = form.action + '?s=' + encodeURIComponent( feld.value.trim() );
			li.append( alle );
			if ( nachweis && da.some( ( z ) => z.bild ) ) li.append( Object.assign( baue( 'a', 'vorschlaege__fotos', 'Bildnachweise' ), { href: nachweis } ) );
			ul.append( li );
			kasten.replaceChildren( ...( nah && da.length ? [ baue( 'p', '', 'Vielleicht meinst du' ) ] : [] ), ul );
			kasten.hidden = false;
			if ( rahmen ) { rahmen.classList.add( 'sucht' ); rahmen.scrollTop = 0; }
			if ( liste ) sage( ( [ 'Kein Vorschlag', 'Ein Vorschlag' ][ da.length ] || da.length + ' Vorschläge' ) + ' unter dem Suchfeld' );
		};
		const beginne = () => { if ( ! liste ) lade( form.dataset.vorschlag ).then( () => { if ( document.activeElement === feld && feld.value !== feld.defaultValue ) auf(); } ); };
		feld.addEventListener( 'focus', beginne );
		feld.addEventListener( 'input', auf );
		form.addEventListener( 'keydown', ( e ) => {
			if ( e.key === 'Escape' && ! kasten.hidden ) { e.preventDefault(); e.stopPropagation(); feld.focus(); zu(); return; }
			if ( e.key !== 'ArrowDown' && e.key !== 'ArrowUp' ) return;
			if ( kasten.hidden && e.target === feld && e.key === 'ArrowDown' ) auf();
			const reihe = [ feld, ...kasten.querySelectorAll( 'a' ) ], n = reihe.indexOf( e.target );
			if ( kasten.hidden || n < 0 ) return;
			e.preventDefault();
			reihe[ ( n + ( e.key === 'ArrowDown' ? 1 : reihe.length - 1 ) ) % reihe.length ].focus();
		} );
		form.addEventListener( 'focusout', ( e ) => { if ( e.relatedTarget && ! form.contains( e.relatedTarget ) ) zu(); } );
		addEventListener( 'pointerdown', ( e ) => { if ( ! form.contains( e.target ) ) zu(); } );
		addEventListener( 'pagehide', zu );
		if ( document.activeElement === feld ) beginne();
	} );
} )();
