/* „Zu Hause“: einen Platz auf den Tribünen antippen, nach Gegner und Ergebnis sieben, das Bild teilen. Gespeichert wird nichts. */
( () => {
	const main = document.querySelector( '.daheim' ), d = JSON.parse( document.getElementById( 'h-daten' )?.textContent || 'null' );
	if ( ! main || ! d ) return;
	const $ = ( s ) => main.querySelector( s ), tafel = $( '.daheim__tafel' ), gegner = $( '#h-gegner' ), ergebnis = $( '#h-art' ), legende = $( '.daheim__legende' ), bilder = [ ...main.querySelectorAll( 'svg.tribuene' ) ];
	const MONATE = 'Januar Februar März April Mai Juni Juli August September Oktober November Dezember'.split( ' ' ), REIHE = 13, SVG = 'http://www.w3.org/2000/svg', NB = '\u00a0';
	const el = ( n, k, t ) => { const e = document.createElement( n ); if ( k ) e.className = k; if ( t !== undefined ) e.textContent = t; return e; };
	const zeit = ( j ) => `${ j }/${ String( ( j + 1 ) % 100 ).padStart( 2, '0' ) }`;
	const datum = ( t ) => ( t > 999999 ? `${ t % 100 }.${ NB }${ MONATE[ Math.floor( t / 100 ) % 100 - 1 ] } ${ Math.floor( t / 10000 ) }` : `${ MONATE[ t % 100 - 1 ] } ${ Math.floor( t / 100 ) }` );

	/* ---------- Plätze: dieselbe Rechnung wie dct_heim_platz() und dct_heim_sitz() in inc/zu-hause.php ---------- */
	const reihen = d.reihen.map( ( r ) => r.length + 0 ), plaetze = [], offen = [];
	if ( d.offen.length && ! d.reihen[ 1 ].some( ( r ) => r[ 0 ] === d.jetzt ) ) { d.reihen[ 1 ].push( [ d.jetzt, 1, [] ] ); reihen[ 1 ]++; }
	const ort = ( seite, i, k, n ) => { const breit = ( 270 + 1.7 * i ) / n, t = ( k - ( n - 1 ) / 2 ) / ( n / 2 ); return { x: 206 + ( k - ( n - 1 ) / 2 ) * breit, y: ( reihen[ seite ] - i ) * REIHE + 14 - 12 * ( 1 - t * t ), breit }; };
	const sitz = ( { x, y, breit }, art, mehr = 0 ) => {
		const b = breit * .76 + 2 * mehr, [ h, r ] = { s: [ 10, 3.5 ], u: [ 6.5, 2.5 ], n: [ 3, 1 ] }[ mehr ? 's' : art ], hoch = h + mehr;
		return `M${ ( x - b / 2 ).toFixed( 1 ) } ${ ( y + mehr ).toFixed( 1 ) }v${ -( hoch + mehr - r ) }q0-${ r } ${ r }-${ r }h${ ( b - 2 * r ).toFixed( 1 ) }q${ r } 0 ${ r } ${ r }v${ hoch + mehr - r }z`;
	};
	d.reihen.forEach( ( liste, seite ) => liste.forEach( ( [ jahr, liga, spiele ], i ) => {
		const frei = seite && jahr === d.jetzt ? d.offen : [], n = spiele.length + frei.length;
		spiele.forEach( ( [ tag, g, tore, gegen ], k ) => plaetze.push( { ...ort( seite, i, k, n ), seite, jahr, liga, k, tag, g, tore, gegen, art: tore > gegen ? 's' : tore === gegen ? 'u' : 'n' } ) );
		frei.forEach( ( [ tag, name, url ], k ) => offen.push( { ...ort( seite, i, spiele.length + k, n ), seite, jahr, k: spiele.length + k, tag, name, url, offen: true } ) );
	} ) );
	const alle = plaetze.concat( offen );
	if ( ! alle.length ) return;

	/* ---------- Zeichnen ---------- */
	const ebene = bilder.map( ( b ) => { const g = document.createElementNS( SVG, 'g' ), w = document.createElementNS( SVG, 'path' ); g.setAttribute( 'class', 'tribuene__treffer' ); w.setAttribute( 'class', 'tribuene__wahl' ); b.append( g, w ); return { g, w }; } );
	let treffer = plaetze, wahl = plaetze[ plaetze.length - 1 ];
	const passt = ( s ) => ( gegner.value === '' || d.gegner[ s.g ][ 0 ] === gegner.value ) && ( { '': true, null: s.gegen === 0, fuenf: s.tore > 4 }[ ergebnis.value ] ?? s.art === ergebnis.value );
	const gesiebt = () => gegner.value !== '' || ergebnis.value !== '';
	const zaehle = ( l ) => [ 's', 'u', 'n' ].map( ( a ) => l.filter( ( s ) => s.art === a ).length );
	const WORT = [ [ 'Sieg', 'Siege' ], [ 'Remis', 'Remis' ], [ 'Niederlage', 'Niederlagen' ] ];

	/* ---------- Die Tafel ---------- */
	const stand = el( 'p', 'daheim__stand' ), text = el( 'p', 'daheim__spiel' ), wege = el( 'p', 'daheim__wege' ), knoepfe = el( 'div', 'daheim__blaettern' );
	const knopf = ( weite, name, klasse ) => { const k = el( 'button' ); k.type = 'button'; k.setAttribute( 'aria-label', name ); k.append( el( 'i', klasse ) ); k.addEventListener( 'click', () => { if ( k.getAttribute( 'aria-disabled' ) !== 'true' ) zeige( liste()[ liste().indexOf( wahl ) + weite ] ); } ); knoepfe.append( k ); return k; };
	const liste = () => ( gesiebt() ? treffer : alle );
	const zurueck = knopf( -1, 'Ein Spiel zurück', 'winkel winkel--links' ), vor = knopf( 1, 'Ein Spiel weiter', 'winkel' );
	tafel.append( stand, text, wege, knoepfe );
	const adresse = ( s ) => ( s.offen ? s.url : d.zettel ? `${ d.zettel }${ s.jahr }-${ String( ( s.jahr + 1 ) % 100 ).padStart( 2, '0' ) }/gladbach-${ d.gegner[ s.g ][ 1 ] }/` : '' );
	const wer = ( s ) => ( s.offen ? s.name : d.gegner[ s.g ][ 2 ] + d.gegner[ s.g ][ 0 ] );
	function zeige( s ) {
		wahl = s;
		ebene.forEach( ( e, i ) => e.w.setAttribute( 'd', s && s.seite === i ? sitz( s, 's', 2.5 ) : '' ) );
		const l = liste(), i = l.indexOf( s );
		zurueck.setAttribute( 'aria-disabled', String( i < 1 ) );
		vor.setAttribute( 'aria-disabled', String( i < 0 || i > l.length - 2 ) );
		wege.replaceChildren();
		if ( ! s ) {
			stand.className = 'daheim__stand';
			stand.textContent = '0';
			text.replaceChildren( el( 'b', '', 'Kein Spiel' ), el( 'span', '', 'So ein Heimspiel gab es in der Liga noch nie.' ) );
			return;
		}
		stand.className = `daheim__stand ${ s.offen ? 'ist-offen' : `ist-${ s.art }` }`;
		stand.textContent = s.offen ? '–' : `${ s.tore }:${ s.gegen }`;
		const wo = d.ausweich[ s.tag ];
		text.replaceChildren( el( 'b', '', `gegen ${ wer( s ) }` ), el( 'span', '', `${ s.offen ? ( s.tag ? datum( s.tag ) : 'noch ohne Termin' ) : datum( s.tag ) }${ wo ? `, ${ wo }` : '' }` ), el( 'small', '', `Reihe ${ zeit( s.jahr ) }, Platz ${ s.k + 1 }${ s.liga === 2 ? ', 2.' + NB + 'Liga' : '' }` ) );
		const url = adresse( s );
		if ( url ) { const a = el( 'a', 'pfeil', 'Zum Spielzettel' ); a.href = url; a.setAttribute( 'aria-label', `Zum Spielzettel gegen ${ wer( s ) }, ${ s.tag ? datum( s.tag ) : 'noch ohne Termin' }` ); wege.append( a ); }
		if ( ! s.offen && gegner.value !== '' && d.duelle ) { const a = el( 'a', 'pfeil', 'Alle Duelle' ); a.href = `${ d.duelle }${ d.gegner[ s.g ][ 1 ] }/`; wege.append( a ); }
	}
	const siebe = () => {
		treffer = plaetze.filter( passt );
		bilder.forEach( ( b, i ) => {
			b.classList.toggle( 'ist-gesiebt', gesiebt() );
			ebene[ i ].g.replaceChildren( ...( gesiebt() ? [ 'n', 'u', 's' ].map( ( a ) => { const p = document.createElementNS( SVG, 'path' ); p.setAttribute( 'class', `ist-${ a }` ); p.setAttribute( 'd', treffer.filter( ( s ) => s.seite === i && s.art === a ).map( ( s ) => sitz( s, a ) ).join( '' ) ); return p; } ) : [] ) );
		} );
		// Wer nur Siege sehen will, braucht keine „0 Niederlagen“.
		const nur = 'sun'.indexOf( ergebnis.value || '-' );
		legende.classList.toggle( 'ist-gesiebt', gesiebt() );
		zaehle( treffer ).forEach( ( n, i ) => { const z = legende.children[ i ]; z.hidden = nur >= 0 && nur !== i || ! n && treffer.length > 0 && ergebnis.value !== ''; z.replaceChildren( el( 'b', '', n ), ` ${ WORT[ i ][ n === 1 ? 0 : 1 ] }` ); } );
		zeige( treffer.includes( wahl ) || ( ! gesiebt() && wahl ) ? wahl : treffer[ treffer.length - 1 ] );
	};
	[ gegner, ergebnis ].forEach( ( e ) => e.addEventListener( 'change', siebe ) );

	/* ---------- Antippen: Der nächste Platz zählt, so trifft man auch mit dem Daumen. ---------- */
	bilder.forEach( ( b, seite ) => {
		const finde = ( e ) => {
			const r = b.getBoundingClientRect(), k = 394 / r.width, x = ( e.clientX - r.left ) * k, y = ( e.clientY - r.top ) * k + 5;
			let best = null, weit = 26 * 26;
			for ( const s of gesiebt() ? treffer : alle ) { if ( s.seite !== seite ) continue; const w = ( s.x - x ) ** 2 + ( s.y - y ) ** 2; if ( w < weit ) { weit = w; best = s; } }
			return best;
		};
		b.addEventListener( 'click', ( e ) => { const s = finde( e ); if ( s ) zeige( s ); } );
	} );

	/* ---------- Das Bild ---------- */
	const teilen = $( '[data-bild]' );
	teilen.hidden = ! window.dctBild;
	teilen.addEventListener( 'click', () => {
		const n = zaehle( treffer ), bilanz = n.map( ( x, i ) => `${ x }${ NB }${ WORT[ i ][ x === 1 ? 0 : 1 ] }` ).join( ', ' ), g = gegner.value === '' ? '' : ` gegen ${ wer( treffer[ 0 ] || { g: d.gegner.findIndex( ( x ) => x[ 0 ] === gegner.value ) } ) }`;
		const was = { '': '', null: 'ohne Gegentor', fuenf: 'mit fünf Toren und mehr', s: ' ', u: ' ', n: ' ' }[ ergebnis.value ], eins = treffer.length === 1, menge = `${ treffer.length.toLocaleString( 'de-DE' ) } ${ was === ' ' ? WORT[ 'sun'.indexOf( ergebnis.value ) ][ eins ? 0 : 1 ] : eins ? 'Heimspiel' : 'Heimspiele' }`;
		window.dctBild( {
			ueber: was ? `${ `${ menge } ${ was }`.trim() } seit 1965` : `${ menge } seit 1965: ${ bilanz }`, zahl: '', satz: `Gladbach zu Hause${ g }`, datei: `gladbach-zu-hause${ gegner.value === '' ? '' : `-${ d.gegner.find( ( x ) => x[ 0 ] === gegner.value )[ 1 ] }` }`,
			text: `Gladbach zu Hause${ g }: ${ was ? `${ menge } ${ was }`.trim() : bilanz } seit 1965. Jeder Platz ist ein Spiel, jede Reihe eine Saison.`, alt: `Zwei Tribünen aus Sitzen, jeder ein Heimspiel${ g }: ${ bilanz }`,
			grafik: ( c, b, h, f ) => {
				// Unter den Tribünen stehen Name und Zahl, darunter die Erklärung: zusammen 262 hoch.
				const k = Math.min( b / 788, ( h - 262 ) / ( reihen[ 0 ] * REIHE + 14 ) ), rand = ( b - 788 * k ) / 2, unten = ( h - 262 + ( reihen[ 0 ] * REIHE + 14 ) * k ) / 2;
				// Wie auf der Seite: Beim Sieben leuchten auch die Niederlagen.
				const grund = { s: f.GRUEN, u: f.GRAU, n: f.DUMPF }, farbe = { s: f.GRUEN, u: f.GRAU, n: gesiebt() ? f.WEISS : f.DUMPF };
				[ 0, 1 ].forEach( ( seite ) => {
					c.save();
					c.translate( rand + seite * 394 * k, unten - ( reihen[ seite ] * REIHE + 14 ) * k );
					c.scale( k, k );
					plaetze.filter( ( s ) => s.seite === seite ).forEach( ( s ) => { const an = passt( s ); c.globalAlpha = an ? 1 : .16; c.fillStyle = an ? farbe[ s.art ] : grund[ s.art ]; c.fill( new Path2D( sitz( s, s.art ) ) ); } );
					c.restore();
					const l = treffer.filter( ( s ) => s.seite === seite ), z = zaehle( l );
					c.textAlign = 'center';
					c.fillStyle = f.WEISS; c.font = '900 42px Sofia'; c.fillText( seite ? 'Borussia-Park' : 'Bökelberg', rand + ( seite * 394 + 206 ) * k, unten + 62 );
					c.fillStyle = f.MATT; c.font = '600 28px Instrument'; c.fillText( was ? `${ l.length } ${ was === ' ' ? WORT[ 'sun'.indexOf( ergebnis.value ) ][ l.length === 1 ? 0 : 1 ] : l.length === 1 ? 'Spiel' : 'Spiele' }` : `${ z[ 0 ] } S · ${ z[ 1 ] } U · ${ z[ 2 ] } N`, rand + ( seite * 394 + 206 ) * k, unten + 102 );
					c.textAlign = 'left';
				} );
				// Die Erklärung für alle, die nur das Bild sehen
				c.fillStyle = f.WEISS; c.font = '600 32px Instrument';
				c.fillText( 'Jeder Platz ist ein Heimspiel, jede Reihe eine Saison.', 0, unten + 190, b );
				let x = 0;
				[ ...[ 's', 'u', 'n' ].filter( ( a, i ) => ! gesiebt() || n[ i ] ).map( ( a ) => [ a, WORT[ 'sun'.indexOf( a ) ][ 0 ], 1 ] ), ...( gesiebt() ? [ [ 's', 'anderes Spiel', .22 ] ] : [] ) ].forEach( ( [ a, wort, kraft ] ) => {
					c.save(); c.translate( x, unten + 246 ); c.scale( 2.4, 2.4 ); c.globalAlpha = kraft; c.fillStyle = farbe[ a ]; c.fill( new Path2D( sitz( { x: 6, y: 0, breit: 14 }, a ) ) ); c.restore();
					c.fillStyle = f.MATT; c.font = '600 28px Instrument'; c.fillText( wort, x + 40, unten + 246 );
					x += 40 + c.measureText( wort ).width + 44;
				} );
			},
		} );
	} );
	siebe();
} )();
