/* „Jedes Spiel“: Das Feld wird gezeichnet, sobald die Spiele geladen sind. Jeder Schritt im Text sagt in data-bild, was es zeigt. */
( () => {
	const main = document.querySelector( '.jedes' ), extra = JSON.parse( document.getElementById( 'j-extra' )?.textContent || 'null' ), feld = main?.querySelector( '.jedes__feld' );
	if ( ! feld || ! extra ) return;
	const $ = ( s ) => main.querySelector( s ), schritte = [ ...main.querySelectorAll( '.jedes__schritt' ) ], achse = [ ...main.querySelectorAll( '.jedes__achse span' ) ], zeile = $( '.jedes__zeile' );
	const gegner = $( '#j-gegner' ), trainer = $( '#j-trainer' ), ordnungen = [ ...main.querySelectorAll( '[name="j-ordnung"]' ) ], selbst = $( '.jedes__schritt--selbst' ), summe = $( '.jedes__summe' );
	const MONATE = 'Januar Februar März April Mai Juni Juli August September Oktober November Dezember'.split( ' ' );
	const BREIT = 38.5, AUSWAERTS = 19.5, DAUER = 650, ruhig = matchMedia( '(prefers-reduced-motion:reduce)' );
	const el = ( n, k, t ) => { const e = document.createElement( n ); if ( k ) e.className = k; if ( t ) e.textContent = t; return e; };
	const den = ( n ) => ( { HSV: 'den HSV', 'Stuttgarter Kickers': 'die Stuttgarter Kickers', 'VfB Leipzig': 'den VfB Leipzig' }[ n ] || n );
	const saison = ( t ) => Math.floor( t / 10000 ) - ( t % 10000 < 701 ? 1 : 0 ), heute = ( g ) => ( g === 'Meiderich' ? 'Duisburg' : g );
	let spiele = [], jahre = [], oben = {}, hoch = 1, lage = null, ziel = null, von = null, start = 0, lauf = 0, gewaehlt = -1, zeigt = -1, breite = 0, hoehe = 0, auswahl = null, farben = {}, offen = false, fahnentext = '';
	const bild = el( 'canvas' ), stift = bild.getContext( '2d' );

	/* ---------- Spiele und ihre Plätze im Feld ---------- */
	const lade = ( d ) => {
		const alle = d.spiele.map( ( s ) => [ Math.abs( s[ 0 ] ), s[ 1 ], d.gegner[ s[ 2 ] ], s[ 3 ], s[ 4 ], s[ 5 ] || '' ] ).concat( extra.laufend ).sort( ( a, b ) => a[ 0 ] - b[ 0 ] );
		let y = 0;
		const je = new Map();
		alle.forEach( ( s ) => { const j = saison( s[ 0 ] ); if ( ! je.has( j ) ) je.set( j, [] ); je.get( j ).push( s ); } );
		jahre = [ ...je.keys() ];
		jahre.forEach( ( j, i ) => { if ( i && j % 10 === 0 ) y += .7; oben[ j ] = y++; } );
		hoch = y;
		je.forEach( ( liste, j ) => {
			const art = ( s ) => ( s[ 3 ] > s[ 4 ] ? 0 : s[ 3 ] === s[ 4 ] ? 1 : 2 ), n = [ 0, 0, 0 ], ort = [ 0, 0 ];
			liste.forEach( ( s ) => n[ art( s ) ]++ );
			const ab = [ 0, n[ 0 ], n[ 0 ] + n[ 1 ] ];
			liste.forEach( ( s, i ) => spiele.push( { tag: s[ 0 ], heim: s[ 1 ], gegner: s[ 2 ], tore: s[ 3 ], gegen: s[ 4 ], wer: s[ 5 ] || '', jahr: j, art: art( s ), y: oben[ j ], x: { zeit: i, ergebnis: ab[ art( s ) ]++, ort: s[ 1 ] ? ort[ 0 ]++ : AUSWAERTS + ort[ 1 ]++ } } ) );
		} );
	};

	/* ---------- Zeichnen ---------- */
	const messen = () => {
		const r = feld.getBoundingClientRect(), d = Math.min( 3, devicePixelRatio || 1 ), s = getComputedStyle( main );
		breite = Math.round( r.width * d );
		hoehe = Math.round( r.height * d );
		if ( bild.width !== breite || bild.height !== hoehe ) { bild.width = breite; bild.height = hoehe; }
		farben = { art: [ '--gruen-hell', '--d-remis', '--d-nieder' ].map( ( f ) => s.getPropertyValue( f ).trim() ), rand: '#fff', grund: s.getPropertyValue( '--schwarz' ).trim(), matt: '#1d2923' };
	};
	const male = () => {
		const w = breite / BREIT, h = hoehe / hoch, gw = Math.max( 1, Math.round( w * .14 ) ), gh = Math.max( 1, Math.round( h * .2 ) );
		stift.clearRect( 0, 0, breite, hoehe );
		/* Zuerst alle Kästchen matt, darüber in Farbe, was gerade gemeint ist. */
		for ( let art = -1; art < 3; art++ ) {
			stift.fillStyle = art < 0 ? farben.matt : farben.art[ art ];
			for ( let i = 0; i < spiele.length; i++ ) {
				const hell = lage[ i * 2 + 1 ];
				if ( art < 0 ? hell > .99 : spiele[ i ].art !== art || hell < .01 ) continue;
				const x = Math.round( lage[ i * 2 ] * w ), y = Math.round( spiele[ i ].y * h ), hoch1 = Math.round( ( spiele[ i ].y + 1 ) * h ) - gh - y;
				/* Ein Remis ist nur halb so hoch. So erkennt man es auch, wenn Grün und Grau gleich aussehen. */
				const weg = art === 1 ? Math.max( 1, Math.round( hoch1 * .28 ) ) : 0;
				stift.globalAlpha = art < 0 ? 1 : hell;
				stift.fillRect( x, y + weg, Math.round( ( lage[ i * 2 ] + 1 ) * w ) - gw - x, hoch1 - 2 * weg );
			}
		}
		stift.globalAlpha = 1;
		/* Ein einzelnes Spiel wächst aus der Reihe heraus, sonst findet man es auf dem Handy nicht. */
		const gross = zeigt >= 0 ? zeigt : gewaehlt;
		if ( gross >= 0 || offen ) {
			const b = Math.round( Math.max( w, h ) * 1.7 ), r = Math.max( 2, Math.round( breite / feld.clientWidth * 2 ) ), [ x, y ] = mitte( gross ), l = Math.round( x - b / 2 ), t = Math.round( y - b / 2 );
			[ [ farben.grund, 2 * r ], [ farben.rand, r ], [ gross >= 0 ? farben.art[ spiele[ gross ].art ] : farben.grund, 0 ] ].forEach( ( [ f, mehr ] ) => {
				stift.fillStyle = f;
				stift.fillRect( l - mehr, t - mehr, b + 2 * mehr, b + 2 * mehr );
			} );
		}
	};
	/* Die Mitte des großen Kästchens, am Rand rückt es ganz ins Feld. Ohne Nummer ist es das Spiel, das als nächstes kommt. */
	const mitte = ( i ) => {
		const letzte = jahre[ jahre.length - 1 ], x = i >= 0 ? lage[ i * 2 ] : spiele.filter( ( s ) => s.jahr === letzte ).length, y = i >= 0 ? spiele[ i ].y : oben[ letzte ];
		const w = breite / BREIT, h = hoehe / hoch, halb = Math.max( w, h ) * .85 + breite / feld.clientWidth * 2;
		return [ Math.min( breite - halb, Math.max( halb, ( x + .43 ) * w ) ), Math.min( hoehe - halb, Math.max( halb, ( y + .4 ) * h ) ) ];
	};
	const haenge = () => {
		fahne.hidden = ! fahnentext || zeigt >= 0 || ( gewaehlt < 0 && ! offen );
		if ( fahne.hidden ) return;
		const [ x, y ] = mitte( gewaehlt );
		fahne.textContent = fahnentext;
		fahne.classList.toggle( 'ist-links', x > breite / 2 );
		fahne.style.cssText = `top:${ y / hoehe * 100 }%;left:${ x / breite * 100 }%`;
	};
	const weich = ( t ) => ( t < .5 ? 4 * t * t * t : 1 - Math.pow( -2 * t + 2, 3 ) / 2 );
	const schritt = ( jetzt ) => {
		const seit = jetzt - start;
		let fertig = true;
		for ( let i = 0; i < spiele.length; i++ ) {
			/* Die Zeilen kommen kurz nacheinander in Bewegung, von 1965 bis heute. */
			const t = Math.min( 1, Math.max( 0, ( seit - spiele[ i ].y / hoch * 350 ) / DAUER ) ), k = weich( t );
			if ( t < 1 ) fertig = false;
			lage[ i * 2 ] = von[ i * 2 ] + ( ziel[ i * 2 ] - von[ i * 2 ] ) * k;
			lage[ i * 2 + 1 ] = von[ i * 2 + 1 ] + ( ziel[ i * 2 + 1 ] - von[ i * 2 + 1 ] ) * k;
		}
		male();
		lauf = fertig ? 0 : requestAnimationFrame( schritt );
	};

	/* ---------- Was das Feld zeigt ---------- */
	let ordnung = 'zeit';
	const passt = ( b ) => ( s ) => ( ! b.jahre || b.jahre.includes( s.jahr ) ) && ( ! b.tage || ( s.tag >= b.tage[ 0 ] && s.tag <= b.tage[ 1 ] ) ) && ( ! b.gegner || heute( s.gegner ) === b.gegner ) && ( ! b.zeiten || b.zeiten.some( ( z ) => s.tag >= z[ 0 ] && s.tag <= z[ 1 ] ) );
	const jahresmarken = ( liste ) => {
		feld.querySelectorAll( '.jedes__jahr--hell' ).forEach( ( e ) => e.remove() );
		/* Zwei Zeilen direkt untereinander: Die Zahlen rücken so weit auseinander, dass man beide lesen kann. */
		const eng = liste.length === 2 ? Math.max( 0, 15 - ( oben[ liste[ 1 ] ] - oben[ liste[ 0 ] ] ) / hoch * feld.clientHeight ) / 2 : 0;
		liste.forEach( ( j, i ) => {
			const e = el( 'span', 'jedes__jahr jedes__jahr--hell', String( j ) );
			e.style.top = `calc(${ ( oben[ j ] + .4 ) / hoch * 100 }% ${ i ? '+' : '-' } ${ eng }px)`;
			e.setAttribute( 'aria-hidden', 'true' );
			feld.append( e );
		} );
		/* Wo eine helle Marke steht, weicht die graue vom Jahrzehnt. */
		const platz = 17 / Math.max( 1, feld.clientHeight ) * hoch;
		feld.querySelectorAll( '.jedes__jahr:not(.jedes__jahr--hell)' ).forEach( ( e ) => e.classList.toggle( 'ist-weg', liste.some( ( j ) => Math.abs( oben[ j ] - oben[ e.dataset.jahr ] ) < platz ) ) );
	};
	const fahne = $( '.jedes__fahne' ) || feld.appendChild( el( 'b', 'jedes__fahne' ) );
	fahne.setAttribute( 'aria-hidden', 'true' );
	const zeige = ( b ) => {
		const gilt = passt( b );
		ordnung = b.ordnung || 'zeit';
		auswahl = spiele.map( gilt );
		von = Float32Array.from( lage );
		ziel = new Float32Array( spiele.length * 2 );
		spiele.forEach( ( s, i ) => { ziel[ i * 2 ] = s.x[ ordnung ]; ziel[ i * 2 + 1 ] = auswahl[ i ] ? 1 : 0; } );
		/* Eine Fahne mit dem Tag 0 hängt am nächsten Spiel, das noch nicht gespielt ist. */
		fahnentext = b.fahne?.[ 1 ] || '';
		offen = b.fahne?.[ 0 ] === 0;
		gewaehlt = b.fahne ? spiele.findIndex( ( s ) => s.tag === b.fahne[ 0 ] ) : -1;
		zeigt = -1;
		zeile.textContent = matchMedia( '(hover: hover)' ).matches ? 'Zeig auf ein Kästchen.' : 'Tippe auf ein Kästchen.';
		haenge();
		const j = b.zeilen || b.jahre || [];
		jahresmarken( j.length > 2 ? [ j[ 0 ], j[ j.length - 1 ] ] : j );
		const texte = { zeit: [ 'Erstes Spiel', 'Letztes Spiel' ], ort: [ 'Zu Hause', 'Auswärts' ], ergebnis: [ 'Siege', 'Niederlagen' ] }[ ordnung ];
		achse.forEach( ( a, i ) => { a.textContent = texte[ i ]; } );
		main.dataset.ordnung = ordnung;
		cancelAnimationFrame( lauf );
		if ( ruhig.matches ) { lage = Float32Array.from( ziel ); lauf = 0; male(); } else { start = performance.now(); lauf = requestAnimationFrame( schritt ); }
	};

	/* ---------- Ein Spiel ansehen ---------- */
	const zettel = ( s ) => {
		if ( ! extra.zettel ) return '';
		const g = s.gegner.replace( 'Union Berlin', 'Union' ).toLowerCase().replace( /[äöüß]/g, ( z ) => ( { ä: 'ae', ö: 'oe', ü: 'ue', ß: 'ss' }[ z ] ) ).normalize( 'NFD' ).replace( /[\u0300-\u036f]/g, '' ).replace( /[^a-z0-9]+/g, '-' );
		return `${ extra.zettel }${ s.jahr }-${ String( ( s.jahr + 1 ) % 100 ).padStart( 2, '0' ) }/${ s.heim ? `gladbach-${ g }` : `${ g }-gladbach` }/`;
	};
	const satz = ( s ) => `${ s.heim ? 'zu Hause' : 'auswärts' } gegen ${ den( s.gegner ) }, ${ s.tag % 100 }.\u00a0${ MONATE[ Math.floor( s.tag / 100 ) % 100 - 1 ] }\u00a0${ Math.floor( s.tag / 10000 ) }`;
	/* „Heynckes 1, 12 E; Kulik 94“ wird „Tore: Heynckes 2, Kulik“. */
	const wer = ( t ) => ! /\d/.test( t ) ? t[ 0 ].toUpperCase() + t.slice( 1 ) : 'Tore: ' + t.split( '; ' ).map( ( x ) => { const [ , n, m ] = x.match( /^(\D+?) (\d.*)$/ ), z = m.split( ', ' ).length; return z > 1 ? `${ n }\u00a0${ z }` : n; } ).join( ', ' );
	const nenne = ( i, fest ) => {
		if ( i < 0 ) return;
		const s = spiele[ i ], story = extra.storys[ s.tag ], weg = story ? story[ 1 ] : zettel( s );
		zeigt = i;
		if ( fest ) gewaehlt = i;
		fahne.hidden = true;
		offen = false;
		zeile.replaceChildren( el( 'b', '', `${ s.tore }:${ s.gegen }` ), ' ' + satz( s ) + '. ' );
		if ( weg ) { const a = el( 'a', '', story ? 'Die Geschichte dazu' : 'Zum Spielzettel' ); a.href = weg; zeile.append( a ); }
		if ( s.wer ) zeile.append( ' ', el( 'small', '', wer( s.wer ) ) );
		bild.setAttribute( 'aria-valuenow', i + 1 );
		bild.setAttribute( 'aria-valuetext', `${ s.tore }:${ s.gegen } ${ satz( s ) }` );
		if ( ! lauf ) male();
	};
	const finde = ( e, grob ) => {
		const r = bild.getBoundingClientRect(), x = ( e.clientX - r.left ) / r.width * BREIT, y = ( e.clientY - r.top ) / r.height * hoch;
		let beste = -1, nah = grob;
		spiele.forEach( ( s, i ) => {
			const dx = Math.max( 0, Math.abs( s.x[ ordnung ] + .43 - x ) - .5 ) * r.width / BREIT, dy = Math.max( 0, Math.abs( s.y + .4 - y ) - .5 ) * r.height / hoch;
			/* Hervorgehobene Spiele fängt der Finger leichter. */
			const d = Math.hypot( dx, dy ) + ( auswahl[ i ] ? 0 : 5 );
			if ( d < nah ) { nah = d; beste = i; }
		} );
		return beste;
	};
	bild.addEventListener( 'pointermove', ( e ) => {
		if ( e.pointerType !== 'mouse' || lauf ) return;
		const i = finde( e, 8 );
		if ( i !== zeigt && i >= 0 ) nenne( i );
	} );
	bild.addEventListener( 'click', ( e ) => { if ( ! lauf ) nenne( finde( e, 16 ), true ); } );
	bild.addEventListener( 'keydown', ( e ) => {
		const jetzt = zeigt >= 0 ? zeigt : 0, s = spiele[ jetzt ], reihe = ( j ) => spiele.findIndex( ( x ) => x.jahr === j );
		const neu = { ArrowRight: jetzt + 1, ArrowLeft: jetzt - 1, Home: reihe( s.jahr ), End: reihe( s.jahr + 1 ) < 0 ? spiele.length - 1 : reihe( s.jahr + 1 ) - 1 };
		[ [ 'ArrowDown', 1 ], [ 'ArrowUp', -1 ] ].forEach( ( [ k, d ] ) => { const r = reihe( s.jahr + d ); neu[ k ] = r < 0 ? jetzt : Math.min( r + jetzt - reihe( s.jahr ), spiele.map( ( x ) => x.jahr ).lastIndexOf( s.jahr + d ) ); } );
		if ( ! ( e.key in neu ) ) return;
		e.preventDefault();
		nenne( Math.max( 0, Math.min( spiele.length - 1, neu[ e.key ] ) ), true );
	} );

	/* ---------- Selbst suchen ---------- */
	const suche = () => {
		const g = gegner.value, t = trainer.value, b = { ordnung: ordnungen.find( ( o ) => o.checked ).value };
		if ( g ) b.gegner = g;
		if ( t ) {
			b.zeiten = extra.trainer[ t ];
			b.zeilen = [ ...new Set( [ saison( b.zeiten[ 0 ][ 0 ] ), saison( b.zeiten[ b.zeiten.length - 1 ][ 1 ] ) ] ) ];
		}
		selbst.dataset.bild = JSON.stringify( b );
		const n = [ 0, 0, 0 ], gilt = passt( b );
		spiele.forEach( ( s ) => { if ( gilt( s ) ) n[ s.art ]++; } );
		const alle = n[ 0 ] + n[ 1 ] + n[ 2 ], wo = `${ g ? ` gegen ${ den( g ) }` : '' }${ t ? ` unter ${ t }` : '' }`;
		summe.textContent = ! g && ! t ? '' : ! alle ? `Kein Ligaspiel${ wo }.` : `${ alle } ${ alle === 1 ? 'Ligaspiel' : 'Ligaspiele' }${ wo }: ${ n[ 0 ] }\u00a0${ n[ 0 ] === 1 ? 'Sieg' : 'Siege' }, ${ n[ 1 ] }\u00a0Remis, ${ n[ 2 ] }\u00a0${ n[ 2 ] === 1 ? 'Niederlage' : 'Niederlagen' }.`;
		return b;
	};

	fetch( main.dataset.daten ).then( ( r ) => { if ( ! r.ok ) throw 0; return r.json(); } ).then( ( d ) => {
		lade( d );
		lage = new Float32Array( spiele.length * 2 );
		spiele.forEach( ( s, i ) => { lage[ i * 2 ] = s.x.zeit; lage[ i * 2 + 1 ] = 1; } );
		auswahl = spiele.map( () => true );
		Object.entries( { tabindex: 0, role: 'slider', 'aria-label': 'Alle Ligaspiele, mit den Pfeiltasten blättern', 'aria-valuemin': 1, 'aria-valuemax': spiele.length, 'aria-valuenow': 1, 'aria-valuetext': `${ spiele[ 0 ].tore }:${ spiele[ 0 ].gegen } ${ satz( spiele[ 0 ] ) }` } ).forEach( ( [ k, v ] ) => bild.setAttribute( k, v ) );
		Object.keys( extra.trainer ).forEach( ( t ) => trainer.append( new Option( t, t ) ) );
		selbst.hidden = false;
		messen();
		male();
		feld.querySelector( 'svg' ).replaceWith( bild );
		main.classList.add( 'ist-bereit' );
		new ResizeObserver( () => { messen(); haenge(); if ( ! lauf ) male(); } ).observe( feld );
		selbst.addEventListener( 'change', () => zeige( suche() ) );

		/* Der Schritt, der zuletzt über die Leselinie kam, bestimmt das Bild. Über dem ersten steht wieder alles. */
		let aktiv = null;
		const pruefe = () => {
			const linie = innerHeight * ( getComputedStyle( main ).getPropertyValue( '--linie-bei' ) || .6 );
			const neu = schritte.filter( ( s ) => s.getBoundingClientRect().top < linie ).pop() || null;
			if ( neu === aktiv ) return;
			aktiv?.classList.remove( 'ist-dran' );
			aktiv = neu;
			aktiv?.classList.add( 'ist-dran' );
			zeige( aktiv ? JSON.parse( aktiv.dataset.bild ) : {} );
		};
		let gleich = 0;
		addEventListener( 'scroll', () => { gleich ||= requestAnimationFrame( () => { gleich = 0; pruefe(); } ); }, { passive: true } );
		pruefe();
	} ).catch( () => {} );
} )();
