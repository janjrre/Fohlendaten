/* Seite „Wer trug die 10?“: eine Nummer wählen, das Trikot und die Liste wechseln mit. Die Nummer steht in der Adresse, der eigene Name nirgends. */
( () => {
	const kopf = document.querySelector( '[data-nummern]' ), main = kopf?.parentElement;
	if ( ! kopf ) return;
	const d = JSON.parse( kopf.querySelector( 'script' ).textContent ), $ = ( s ) => kopf.querySelector( s );
	const trikot = $( '.rn__trikot' ), feld = $( '#rn-name' ), liste = $( '[data-zeigt="l"]' ), satzfeld = $( '[data-zeigt="s"]' ), mehr = $( '[data-mehr]' ), status = $( '[role="status"]' ), leute = $( '.rn__leute' );
	const WORT = [ 'null', 'eins', 'zwei', 'drei', 'vier', 'fünf', 'sechs', 'sieben', 'acht', 'neun', 'zehn', 'elf', 'zwölf' ], wort = ( n ) => WORT[ n ] ?? n, gross = ( w ) => `${ w }`.replace( /^./, ( z ) => z.toUpperCase() );
	const STOFF = trikot.querySelector( '.rn__stoff' ).getAttribute( 'd' ), NAHT = trikot.querySelector( '.rn__naht' ).getAttribute( 'd' );
	let nr = d.start, merker = 0;

	const tore = () => d.nummern[ nr ].reduce( ( s, p ) => s + p[ 4 ], 0 );
	/* Genau wie dct_nummern_satz() in inc/nummern.php. */
	const satz = () => {
		const n = d.nummern[ nr ].length, t = tore();
		return `${ n === 1 ? 'Nur einer trug' : `${ gross( wort( n ) ) } Spieler trugen` } seit ${ d.ab } die ${ nr }. ${ t ? `${ n === 1 ? 'Er schoss' : 'Zusammen schossen sie' } damit ${ t === 1 ? 'ein Tor' : `${ wort( t ) } Tore` }` : n === 1 ? 'Ein Tor schoss er damit nicht' : 'Ein Tor schoss damit keiner' }.`;
	};
	const eigener = () => feld.value.trim(), name = () => eigener() || d.nummern[ nr ][ 0 ][ 1 ], breite = ( n ) => Math.min( 1, 8 / Math.max( 1, [ ...n ].length ) );
	const zeigeTrikot = ( n = name() ) => {
		const t = trikot.querySelector( '.rn__name' );
		t.textContent = n.toUpperCase();
		t.style.setProperty( '--l', breite( n ) );
		trikot.querySelector( '.rn__zahl' ).textContent = nr;
		trikot.setAttribute( 'aria-label', `Weißes Trikot von hinten: ${ n }, Nummer ${ nr }` );
	};
	const macheZeile = ( [ voll, nach, url, zeit, t, bild ] ) => {
		const li = document.createElement( 'li' ), gesicht = document.createElement( bild ? 'img' : 'span' ), wer = document.createElement( 'span' ), a = document.createElement( url ? 'a' : 'b' ), klein = document.createElement( 'small' );
		gesicht.className = bild ? 'gesicht' : 'gesicht gesicht--ohne';
		if ( bild ) Object.assign( gesicht, { width: 160, height: 160, alt: '', decoding: 'async', src: bild } );
		else { gesicht.setAttribute( 'aria-hidden', 'true' ); gesicht.textContent = nach[ 0 ].toUpperCase(); }
		if ( url ) a.href = url;
		a.textContent = voll;
		klein.textContent = zeit;
		wer.append( a, klein );
		li.append( gesicht, wer );
		if ( t ) { const z = document.createElement( 'span' ); z.className = 'rn__tore'; z.textContent = `${ t } ${ t === 1 ? 'Tor' : 'Tore' }`; li.append( z ); }
		return li;
	};
	const zeige = () => {
		const l = d.nummern[ nr ];
		zeigeTrikot();
		satzfeld.textContent = satz();
		liste.replaceChildren( ...l.map( macheZeile ) );
		leute.classList.remove( 'ist-alle' );
		mehr.hidden = l.length <= d.kurz;
		mehr.textContent = `Alle ${ wort( l.length ) } zeigen`;
		$( `input[value="${ nr }"]` ).checked = true;
	};
	const link = () => `${ location.origin }${ location.pathname }${ location.search }#${ nr }`;
	const sage = () => { const s = document.createElement( 'span' ); s.className = 'screen-reader-text'; s.textContent = satz(); status.replaceChildren( s ); };
	/* Erst merken und ansagen, wenn Ruhe ist: Wer mit den Pfeiltasten durchläuft, hört nur die letzte Nummer, und Safari begrenzt die Adresswechsel. */
	const setze = ( n ) => {
		nr = n;
		zeige();
		clearTimeout( merker );
		status.textContent = '';
		merker = setTimeout( () => { history.replaceState( { eigen: 1 }, '', `#${ nr }` ); sage(); }, 400 );
	};
	const ausAdresse = () => {
		const n = +( /^#(\d{1,2})$/.exec( location.hash )?.[ 1 ] ?? 0 );
		if ( ! d.nummern[ n ] ) return false;
		nr = n;
		zeige();
		return true;
	};

	const alsBild = async () => {
		const l = d.nummern[ nr ], t = tore(), beste = l.reduce( ( a, b ) => b[ 4 ] > a[ 4 ] ? b : a ), wer = name();
		const ging = await window.dctBild?.( {
			ueber: `Mit der ${ nr } auf dem Rücken`, zahl: t ? `${ t } ${ t === 1 ? 'Tor' : 'Tore' }` : `${ l.length } Spieler`, satz: t ? `Seit ${ d.ab }, ${ beste[ 4 ] === t ? '' : 'die meisten ' }von ${ beste[ 0 ] }` : `Seit ${ d.ab }, und keiner traf`, text: satz(), url: link(), datei: `gladbach-nummer-${ nr }`, grafikHoehe: 620,
			alt: `Ein weißes Trikot von hinten mit der Nummer ${ nr }.`,
			grafik: ( c, breit, h, f ) => {
				const m = h / 440;
				c.save();
				c.translate( ( breit - 400 * m ) / 2, -24 * m );
				c.scale( m, m );
				c.fillStyle = f.WEISS;
				c.fill( new Path2D( STOFF ) );
				c.strokeStyle = '#c5d1ca';
				c.lineWidth = 2.5;
				c.stroke( new Path2D( NAHT ) );
				c.textAlign = 'center';
				c.fillStyle = f.SCHWARZ;
				c.font = `900 ${ 50 * breite( wer ) }px Sofia`;
				c.fillText( wer.toUpperCase(), 200, 138 );
				c.fillStyle = '#00803c';
				c.font = '900 208px Sofia';
				c.fillText( nr, 200, 346 );
				c.restore();
			},
		} );
		if ( ! ging ) status.textContent = 'Das Bild ließ sich in deinem Browser nicht erstellen. Der Link funktioniert.';
	};

	kopf.addEventListener( 'change', ( e ) => { if ( e.target.name === 'rn' ) setze( +e.target.value ); } );
	feld.addEventListener( 'input', () => zeigeTrikot() );
	feld.form.addEventListener( 'submit', ( e ) => { e.preventDefault(); feld.blur(); } );
	// Mit der Maus über einem Spieler steht sein Name auf dem Trikot.
	liste.addEventListener( 'pointerover', ( e ) => { const i = [ ...liste.children ].indexOf( e.target.closest( 'li' ) ); if ( e.pointerType === 'mouse' && i >= 0 && ! eigener() ) zeigeTrikot( d.nummern[ nr ][ i ][ 1 ] ); } );
	liste.addEventListener( 'pointerleave', () => zeigeTrikot() );
	kopf.addEventListener( 'click', ( e ) => {
		const k = e.target.closest( 'button' );
		if ( ! k ) return;
		if ( 'mehr' in k.dataset ) { leute.classList.add( 'ist-alle' ); k.hidden = true; liste.children[ d.kurz ]?.querySelector( 'a' )?.focus(); }
		else if ( 'link' in k.dataset ) ( navigator.clipboard?.writeText( link() ) ?? Promise.reject() ).then( () => { status.textContent = 'Der Link ist kopiert.'; }, () => { status.textContent = link(); } );
		else if ( 'bild' in k.dataset ) alsBild();
	} );
	addEventListener( 'hashchange', () => { clearTimeout( merker ); if ( ausAdresse() ) { sage(); kopf.scrollIntoView( { block: 'start' } ); } } );

	// Der Browser setzt beim Zurückgehen Name und Nummer wieder ein.
	if ( ! ausAdresse() ) { const an = +( $( 'input[name="rn"]:checked' )?.value ?? 0 ); if ( d.nummern[ an ] && an !== nr ) { nr = an; zeige(); } else zeigeTrikot(); }
	main.classList.add( 'ist-bereit' );
} )();
