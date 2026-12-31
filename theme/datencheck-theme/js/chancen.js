/* „Gladbachs größte Überraschungen“: Der Regler wählt eine Siegchance, darüber stehen die Spiele, die anders ausgingen. Gespeichert wird nichts. */
( () => {
	const main = document.querySelector( '.chance' ), d = JSON.parse( document.getElementById( 'c-daten' )?.textContent || 'null' );
	if ( ! main || ! d ) return;
	const $ = ( s ) => main.querySelector( s ), feld = $( '.chance__feld' ), regler = $( '.chance__bild input' ), saeulen = [ ...main.querySelectorAll( '.chance__saeulen i' ) ], knoepfe = [ ...main.querySelectorAll( '[data-schritt]' ) ], liste = $( '[data-wer]' );
	const zeige = ( i ) => {
		const [ prozent, satz, zahl, spiele ] = d[ i ], trotz = prozent < 50 ? 'Trotzdem nicht verloren' : 'Trotzdem nicht gewonnen', rest = zahl - spiele.length, mehr = rest ? `und ${ rest === 1 ? 'ein weiteres' : `${ rest } weitere` }` : '';
		feld.style.setProperty( '--i', i );
		saeulen.forEach( ( s, k ) => s.classList.toggle( 'ist-da', k === i ) );
		$( '[data-zahl]' ).textContent = prozent;
		$( '[data-satz]' ).textContent = satz;
		$( '[data-trotz]' ).textContent = trotz;
		$( '[data-trotz]' ).hidden = ! zahl;
		liste.replaceChildren( ...spiele.map( ( [ text, url, jahr ] ) => {
			const li = document.createElement( 'li' ), a = document.createElement( 'a' );
			a.href = url;
			a.textContent = text;
			li.append( a, ` ${ jahr }` );
			return li;
		} ) );
		if ( rest ) liste.append( Object.assign( document.createElement( 'li' ), { textContent: mehr } ) );
		/* Am Rand nicht disabled: Ein gesperrter Knopf verliert den Fokus. */
		knoepfe.forEach( ( k ) => k.setAttribute( 'aria-disabled', String( +k.dataset.schritt < 0 ? i < 1 : i > d.length - 2 ) ) );
		regler.setAttribute( 'aria-valuetext', `${ prozent } Prozent. ${ satz }.${ zahl ? ` ${ trotz }: ${ spiele.map( ( s ) => `${ s[ 0 ] } ${ s[ 2 ] }` ).join( ', ' ) }${ rest ? ` ${ mehr }` : '' }.` : '' }` );
	};
	regler.addEventListener( 'input', () => zeige( +regler.value ) );
	const ansage = document.createElement( 'p' );
	ansage.className = 'screen-reader-text';
	ansage.setAttribute( 'role', 'status' );
	feld.append( ansage );
	let gleich = 0;
	knoepfe.forEach( ( k ) => k.addEventListener( 'click', () => {
		if ( k.getAttribute( 'aria-disabled' ) === 'true' ) return;
		regler.value = +regler.value + +k.dataset.schritt;
		zeige( +regler.value );
		clearTimeout( gleich );
		gleich = setTimeout( () => { ansage.textContent = regler.getAttribute( 'aria-valuetext' ); }, 400 );
	} ) );
	zeige( +regler.value );

	/* Das Bild zum Teilen: die gewählte Chance, das bekannteste Spiel dazu und das ganze Feld. */
	const knopf = $( '[data-bild]' );
	knopf.hidden = ! window.dctBild;
	knopf.addEventListener( 'click', () => {
		const i = +regler.value, [ prozent, bilanz, , spiele ] = d[ i ], [ was, , jahr ] = spiele[ 0 ] || [], wert = ( s, n ) => +s.style.getPropertyValue( n ), hoch = Math.max( ...saeulen.map( ( s ) => wert( s, '--n' ) ) );
		window.dctBild( {
			ueber: 'So standen die Chancen auf einen Gladbacher Sieg', zahl: `${ prozent } %`, satz: was ? `Am Ende ${ was }, ${ jahr }` : bilanz, datei: `gladbach-siegchance-${ prozent }-prozent`,
			text: `Siegchance vor dem Anpfiff: ${ prozent } Prozent. ${ was ? `Am Ende stand es ${ was } (${ jahr }).` : `${ bilanz }.` }`,
			grafikHoehe: 330,
			grafik: ( c, b, h, f ) => {
				const e = b / saeulen.length, k = ( h - 34 ) / hoch;
				saeulen.forEach( ( s, n ) => {
					const x = Math.round( n * e ), w = Math.round( ( n + 1 ) * e ) - x - 2;
					[ [ '--n', f.DUMPF ], [ '--u', f.GRAU ], [ '--s', f.GRUEN ] ].forEach( ( [ name, farbe ] ) => { c.fillStyle = farbe; c.fillRect( x, h - 34 - wert( s, name ) * k, w, wert( s, name ) * k ); } );
				} );
				c.fillStyle = f.WEISS; c.beginPath(); c.arc( ( i + .5 ) * e, h - 12, 11, 0, 7 ); c.fill();
			},
		} );
	} );
} )();
