/* Seite „Wäre, wäre, Fahrradkette“: Saison und Regel wählen, und die Tabelle sortiert sich um. Reihenfolge und Sätze kommen fertig aus inc/regeln.php. Die Wahl steht nur in der Adresse, gespeichert wird nichts. */
( () => {
	const seite = document.querySelector( '[data-regeln]' );
	if ( ! seite ) return;
	const d = JSON.parse( seite.querySelector( 'script' ).textContent ), $ = ( s ) => seite.querySelector( s ), $$ = ( s ) => [ ...seite.querySelectorAll( s ) ];
	const regler = $( 'input[type="range"]' ), status = $( '[role="status"]' ), tafel = $( '.regel__tafel' ), ruhig = matchMedia( '(prefers-reduced-motion: reduce)' ), jahre = Object.keys( d.jahre ).map( Number );
	let [ jahr, regel ] = d.start, uhr = 0;

	const name = ( j ) => `${ j }/${ String( ( j + 1 ) % 100 ).padStart( 2, '0' ) }`;
	const wert = ( z, r ) => r === 'siege' ? z[ 1 ] : r === 'tore' ? z[ 3 ] : r === 'gegen' ? z[ 4 ] : ( r === 'drei' ? 3 : 2 ) * z[ 1 ] + z[ 2 ] + z[ 5 ];
	const folge = ( j, r ) => [ ...d.jahre[ j ].regeln[ r ][ 0 ] ].map( ( b ) => b.charCodeAt( 0 ) - 97 );
	const wir = ( j ) => d.jahre[ j ].zeilen.findIndex( ( z ) => z[ 0 ] === 'Gladbach' );
	const sprung = ( j, r ) => wir( j ) - folge( j, r ).indexOf( wir( j ) );
	const sauber = ( t ) => { const e = document.createElement( 'i' ); e.textContent = t; return e.innerHTML; };

	const saeulen = () => {
		const s = jahre.map( ( j ) => sprung( j, regel ) ), hoch = Math.max( 1, ...s.map( Math.abs ) ), feld = $( '.regel__saeulen' );
		feld.style.setProperty( '--hoch', hoch );
		feld.innerHTML = s.map( ( v, i ) => `<i${ v ? ` class="${ v > 0 ? 'ist-besser' : 'ist-schlechter' }"` : '' } style="--v:${ Math.abs( v ) }"${ jahre[ i ] === jahr ? ' data-hier' : '' }></i>` ).join( '' );
		$( '.regel__bilanz' ).innerHTML = d.regeln[ regel ].bilanz;
	};
	/* Die rechte Spalte fährt von der alten Reihenfolge in die neue, die Striche fahren mit. */
	const zeichne = ( sanft ) => {
		const j = d.jahre[ jahr ], neu = folge( jahr, regel ), n = neu.length, zeilen = j.zeilen;
		const art = ( i, platz ) => zeilen[ i ][ 0 ] === 'Gladbach' ? 'ist-gladbach' : i === platz ? 'ist-gleich' : '';
		const li = ( i, platz, was, a ) => `<li${ a ? ` class="${ a }"` : '' }${ j.unten === platz + 1 ? ' data-unten' : '' }><i>${ platz + 1 }</i> <b>${ sauber( zeilen[ i ][ 0 ] ) }</b> <span>${ was }</span></li>`;
		const damals = jahr < 1995 ? 'zwei' : 'drei', vorher = new Map( sanft ? $$( '.regel__neu li' ).map( ( e, i ) => [ e.querySelector( 'b' ).textContent, i ] ) : [] );
		tafel.style.setProperty( '--n', n );
		$( '.regel__damals' ).innerHTML = zeilen.map( ( z, i ) => li( i, i, wert( z, damals ), art( i, neu.indexOf( i ) ) ) ).join( '' );
		$( '.regel__neu' ).innerHTML = neu.map( ( i, platz ) => li( i, platz, wert( zeilen[ i ], regel ), art( i, platz ) ) ).join( '' );
		$( '.regel__tafel [data-name]' ).textContent = d.regeln[ regel ].name;
		$( '.regel__tafel [data-wert]' ).textContent = d.regeln[ regel ].viele;
		const svg = tafel.querySelector( 'svg' ), linie = ( i, y ) => `M0 ${ i + .5 }L100 ${ y + .5 }`;
		svg.setAttribute( 'viewBox', `0 0 100 ${ n }` );
		svg.innerHTML = zeilen.map( ( z, i ) => `<path class="${ art( i, neu.indexOf( i ) ) }" d="${ linie( i, neu.indexOf( i ) ) }"/>` ).join( '' );
		// Gladbachs Strich liegt über den anderen.
		const wege = [ ...svg.children ];
		svg.append( wege[ wir( jahr ) ] );
		cancelAnimationFrame( uhr );
		if ( sanft && ! ruhig.matches && zeilen.every( ( z ) => vorher.has( z[ 0 ] ) ) ) {
			const felder = $$( '.regel__neu li' ), hoehe = felder[ 1 ].offsetTop - felder[ 0 ].offsetTop, t0 = performance.now(), lauf = ( t ) => {
				const x = Math.min( 1, Math.max( 0, t - t0 ) / 480 ), e = 1 - ( 1 - x ) ** 3;
				neu.forEach( ( i, platz ) => {
					const y = vorher.get( zeilen[ i ][ 0 ] ) * ( 1 - e ) + platz * e;
					felder[ platz ].style.transform = x < 1 ? `translateY(${ ( y - platz ) * hoehe }px)` : '';
					wege[ i ].setAttribute( 'd', linie( i, x < 1 ? y : platz ) );
				} );
				if ( x < 1 ) uhr = requestAnimationFrame( lauf );
			};
			lauf( t0 );
		}
		const [ , titel, text ] = j.regeln[ regel ];
		$( '.regel__wann b' ).textContent = name( jahr );
		$( '.regel__wie' ).textContent = d.regeln[ regel ].kopf;
		$( '#w-stand' ).textContent = titel;
		$( '.regel__text' ).textContent = text;
		$( '.regel__hinweis' ).textContent = j.hinweis;
		$( '.regel__strich' ).hidden = ! j.unten;
		$$( '[data-regel]' ).forEach( ( k ) => k.setAttribute( 'aria-pressed', k.dataset.regel === regel ) );
		$$( '.regel__saeulen i' ).forEach( ( e, i ) => e.toggleAttribute( 'data-hier', jahre[ i ] === jahr ) );
		regler.value = jahr;
		regler.setAttribute( 'aria-valuetext', `${ name( jahr ) }: ${ titel }` );
		$( '[data-weiter="-1"]' ).setAttribute( 'aria-disabled', jahr === jahre[ 0 ] );
		$( '[data-weiter="1"]' ).setAttribute( 'aria-disabled', jahr === jahre.at( -1 ) );
	};

	const raute = () => `#${ name( jahr ).replace( '/', '-' ) }&regel=${ regel }`, link = () => location.origin + location.pathname + location.search + raute();
	const merken = () => history.replaceState( { eigen: 1 }, '', raute() );
	const sagen = () => { status.textContent = ''; };
	const waehle = ( j, r, sanft ) => {
		const andere = r !== regel, gleich = j === jahr;
		jahr = j; regel = r;
		if ( andere ) saeulen();
		zeichne( sanft && gleich );
	};

	seite.addEventListener( 'click', ( e ) => {
		const k = e.target.closest( 'button' ), feld = e.target.closest( '.regel__saeulen' );
		if ( feld ) {
			const r = feld.getBoundingClientRect();
			waehle( jahre[ Math.min( jahre.length - 1, Math.max( 0, Math.floor( ( e.clientX - r.left ) / r.width * jahre.length ) ) ) ], regel ); merken(); sagen(); return;
		}
		if ( ! k ) return;
		sagen();
		if ( k.dataset.regel ) { waehle( jahr, k.dataset.regel, true ); merken(); }
		else if ( k.dataset.weiter ) { const j = jahr + +k.dataset.weiter; if ( d.jahre[ j ] ) { waehle( j, regel ); merken(); } }
		else if ( k.dataset.zeig ) {
			const [ j, r ] = k.dataset.zeig.split( ' ' );
			waehle( +j, r ); merken();
			$( '.regel__buehne' ).scrollIntoView( { behavior: ruhig.matches ? 'auto' : 'smooth', block: 'start' } );
			$( `[data-regel="${ r }"]` ).focus( { preventScroll: true } );
		}
		else if ( 'link' in k.dataset ) ( navigator.clipboard?.writeText( link() ) ?? Promise.reject() ).then( () => { status.textContent = 'Der Link ist kopiert.'; }, () => { status.textContent = link(); } );
		else if ( 'bild' in k.dataset ) bild();
	} );
	regler.addEventListener( 'input', () => { waehle( +regler.value, regel ); sagen(); } );
	regler.addEventListener( 'change', merken );

	/* Das Bild zum Teilen: dieselben zwei Spalten, aber nur die Plätze rund um Gladbach. */
	const bild = async () => {
		const neu = folge( jahr, regel ), zeilen = d.jahre[ jahr ].zeilen, ich = wir( jahr ), da = neu.indexOf( ich ), n = zeilen.length;
		const von = Math.max( 0, Math.min( n - 9, Math.min( ich, da ) - 3 ) ), bis = Math.min( n, Math.max( von + 9, Math.max( ich, da ) + 2 ) );
		const ging = await window.dctBild?.( {
			ueber: `Wäre, wäre, Fahrradkette: ${ name( jahr ) }`, zahl: `${ da + 1 }.`, satz: d.jahre[ jahr ].regeln[ regel ][ 1 ], text: `${ d.regeln[ regel ].kopf }. In Wirklichkeit stand Gladbach auf Platz ${ ich + 1 }.`,
			url: 'fohlendaten.de/andere-regeln', datei: `gladbach-${ name( jahr ).replace( '/', '-' ) }-${ regel }`, farbe: da > ich ? '#fff' : undefined, grafikHoehe: 560,
			alt: `Links die Tabelle von ${ name( jahr ) }, rechts dieselbe Tabelle nach der Regel ${ d.regeln[ regel ].name }`,
			grafik: ( c, br, h, f ) => {
				const z = ( h - 40 ) / ( bis - von ), y = ( p ) => 40 + ( p - von + .5 ) * z, px = Math.min( 34, z * .62 );
				c.textBaseline = 'middle'; c.font = '500 24px Instrument'; c.fillStyle = f.MATT; c.textAlign = 'left'; c.fillText( 'So war es', 0, 14 ); c.textAlign = 'right'; c.fillText( d.regeln[ regel ].name, br, 14 );
				c.save(); c.beginPath(); c.rect( 0, 38, br, h - 38 ); c.clip();
				[ ...zeilen.keys() ].sort( ( a, b ) => ( a === ich ) - ( b === ich ) ).forEach( ( i ) => {
					c.strokeStyle = i === ich ? f.GRUEN : i === neu.indexOf( i ) ? f.DUMPF : f.GRAU; c.lineWidth = i === ich ? 9 : 3;
					c.beginPath(); c.moveTo( br * .4, y( i ) ); c.lineTo( br * .6, y( neu.indexOf( i ) ) ); c.stroke();
				} );
				c.restore();
				for ( let p = von; p < bis; p++ ) {
					[ [ p, 'left', 0 ], [ neu[ p ], 'right', br ] ].forEach( ( [ i, wo, x ] ) => {
						c.textAlign = wo; c.fillStyle = i === ich ? f.GRUEN : f.WEISS ?? '#fff'; c.font = `${ i === ich ? 700 : 500 } ${ px }px Instrument`;
						c.fillText( wo === 'left' ? `${ p + 1 }  ${ zeilen[ i ][ 0 ] }` : `${ zeilen[ i ][ 0 ] }  ${ p + 1 }`, x, y( p ), br * .38 );
					} );
				}
				c.textAlign = 'left';
			},
		} );
		if ( ! ging ) status.textContent = 'Das Bild ließ sich in deinem Browser nicht erstellen. Der Link funktioniert.';
	};

	/* „#2008-09&regel=zwei“ */
	const lesen = () => {
		const m = location.hash.match( /^#(\d{4})-\d\d(?:&regel=([a-z]+))?$/ );
		if ( ! m || ! d.jahre[ m[ 1 ] ] ) return false;
		waehle( +m[ 1 ], d.regeln[ m[ 2 ] ] ? m[ 2 ] : regel );
		return true;
	};
	if ( ! lesen() ) zeichne( false );
	saeulen();
	addEventListener( 'hashchange', lesen );
	seite.classList.add( 'ist-bereit' );
} )();
