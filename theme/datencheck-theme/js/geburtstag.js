/* Geburtstag: Tabellenplatz und Spiele rund um ein Datum. Das Datum verlässt den Browser nicht. */
( () => {
	const main = document.querySelector( '.geburt' ), extra = JSON.parse( document.getElementById( 'g-extra' )?.textContent || 'null' );
	if ( ! main || ! extra ) return;
	const $ = ( s, w = main ) => w.querySelector( s ), form = $( '.geburt__form' ), felder = [ ...form.querySelectorAll( 'input' ) ], fehler = $( '.geburt__fehler' );
	const aus = $( '.geburt__ergebnis' ), regler = $( '.profil input' ), karte = $( '.profil__karte' ), du = $( '.profil__du' ), saeulen = [ ...main.querySelectorAll( '.profil__saeulen li' ) ];
	const MONATE = 'Januar Februar März April Mai Juni Juli August September Oktober November Dezember'.split( ' ' ), WORT = 'null ein zwei drei vier fünf sechs sieben acht neun zehn elf zwölf'.split( ' ' );
	const RANG = ' Erster Zweiter Dritter Vierter Fünfter Sechster Siebter Achter Neunter Zehnter Elfter Zwölfter Dreizehnter Vierzehnter Fünfzehnter Sechzehnter Siebzehnter Achtzehnter Neunzehnter Zwanzigster'.split( ' ' );
	const ruhig = matchMedia( '(prefers-reduced-motion:reduce)' ).matches, zahl = ( n ) => n.toLocaleString( 'de-DE' );
	const zeit = ( j ) => `${ j }/${ String( j + 1 ).slice( 2 ) }`, datum = ( n, genau = true ) => ( genau ? `${ n % 100 }.\u00a0` : '' ) + `${ MONATE[ Math.floor( n / 100 ) % 100 - 1 ] } ${ Math.floor( n / 10000 ) }`;
	const menge = ( n, eins, viele ) => n === 1 ? eins : `${ WORT[ n ] || zahl( n ) } ${ viele }`, gross = ( t ) => t[ 0 ].toUpperCase() + t.slice( 1 );
	const el = ( name, text, klasse ) => { const e = document.createElement( name ); if ( text ) e.textContent = text; if ( klasse ) e.className = klasse; return e; };
	let daten = null, laden = null, karteK = null, fehlt = false, bogen = null;

	/* ---------- Gesichter ---------- */
	// Alle Porträts stecken in einem Bild, das jeder Besuch ganz holt. Einzelne Dateien verrieten dem Server, welcher Tag gefragt war.
	const bemale = ( g ) => {
		const [ url, spalten, zeilen ] = extra.bogen, n = +g.dataset.stelle;
		g.textContent = '';
		g.classList.remove( 'gesicht--ohne' );
		g.style.backgroundImage = `url("${ url }")`;
		g.style.backgroundSize = `${ spalten * 100 }% ${ zeilen * 100 }%`;
		g.style.backgroundPosition = `${ n % spalten / ( spalten - 1 ) * 100 }% ${ zeilen > 1 ? Math.floor( n / spalten ) / ( zeilen - 1 ) * 100 : 0 }%`;
	};
	const gesicht = ( stelle, buchstabe ) => {
		const g = el( 'span', buchstabe, 'gesicht gesicht--ohne' );
		g.setAttribute( 'aria-hidden', 'true' );
		if ( stelle < 0 || ! extra.bogen ) return g;
		g.dataset.stelle = stelle;
		if ( bogen?.fertig ) bemale( g );
		return g;
	};
	const holeBogen = () => {
		if ( bogen || ! extra.bogen ) return;
		bogen = new Image();
		bogen.onload = () => { bogen.fertig = true; main.querySelectorAll( '[data-stelle]' ).forEach( bemale ); };
		bogen.src = extra.bogen[ 0 ];
	};
	// Jedes Spiel hat einen Spielzettel: /saison/2019-20/gladbach-bayern/
	const zettel = ( s ) => {
		if ( s[ 6 ] ) return extra.zettel && s[ 7 ] && extra.zettel + s[ 7 ];
		const j = saisonVon( Math.abs( s[ 0 ] ) ), g = ( daten.gegner[ s[ 2 ] ] ?? s[ 2 ] ).replace( 'Union Berlin', 'Union' ).toLowerCase().replace( /[äöüß]/g, ( z ) => ( { ä: 'ae', ö: 'oe', ü: 'ue', ß: 'ss' }[ z ] ) ).normalize( 'NFD' ).replace( /[\u0300-\u036f]/g, '' ).replace( /[^a-z0-9]+/g, '-' );
		return extra.zettel && `${ extra.zettel }${ zeit( j ).replace( '/', '-' ) }/${ s[ 1 ] ? `gladbach-${ g }` : `${ g }-gladbach` }/`;
	};

	const hole = () => laden ||= fetch( main.dataset.daten ).then( ( r ) => { if ( ! r.ok ) throw 0; return r.json(); } ).then( ( d ) => daten = d ).catch( ( e ) => { laden = null; throw e; } );
	const satz = ( s ) => `${ s[ 3 ] }:${ s[ 4 ] } ${ [ 'auswärts ', 'zu Hause ', '' ][ s[ 1 ] ] }gegen ${ ( daten.gegner[ s[ 2 ] ] ?? s[ 2 ] ).replace( /^(?=HSV$|VfB Leipzig$)/, 'den ' ).replace( /^(?=Stuttgarter Kickers$)/, 'die ' ) }`;
	const tore = ( t ) => t.split( '; ' ).map( ( x ) => x.replace( /^(\D+?) (\d.*)$/, ( _, n, m ) => `${ n } (${ m.replace( /\d+(\+\d+)?/g, ( z, plus ) => plus ? z.replace( '+', '.+' ) : z > 90 ? `90.+${ z - 90 }` : `${ z }.` ).replace( / E\b/g, ' per Elfmeter' ) })` ) ).join( ', ' );
	const saisonVon = ( n ) => Math.floor( n / 10000 ) - ( n % 10000 < 701 ? 1 : 0 );

	/* ---------- Höhenprofil ---------- */
	const zeige = ( i ) => {
		const z = extra.zeiten[ i ], [ jahr, liga, platz, s, u, n, t, g, p, titel, laeuft ] = z;
		saeulen.forEach( ( x, k ) => x.classList.toggle( 'ist-da', k === i ) );
		const kopf = el( 'p' ), text = el( 'p' );
		kopf.append( el( 'b', zeit( jahr ) ), ' ', el( 'strong', ( titel.length ? titel.join( ' und ' ) + ( titel.includes( 'Meister' ) ? '' : `, Platz ${ platz }` ) : `Platz ${ platz }` ) + ( liga === 2 ? ' in der zweiten Liga' : '' ) ) );
		let rest = '';
		if ( daten && ! laeuft ) {
			const da = daten.spiele.filter( ( x ) => saisonVon( Math.abs( x[ 0 ] ) ) === jahr ), hoch = da.filter( ( x ) => x[ 3 ] > x[ 4 ] ).sort( ( a, b ) => ( b[ 3 ] - b[ 4 ] ) - ( a[ 3 ] - a[ 4 ] ) || b[ 3 ] - a[ 3 ] )[ 0 ];
			if ( hoch ) rest = ` Höchster Sieg: ${ satz( hoch ) }.`;
		}
		text.textContent = laeuft ? `Die Saison läuft noch. ${ p } Punkte, ${ t }:${ g } Tore.` : `${ s } Siege, ${ u } Remis, ${ n } Niederlagen, ${ t }:${ g } Tore.${ rest }`;
		karte.replaceChildren( kopf, text );
		( extra.storys[ jahr ] || [] ).forEach( ( [ name, url ] ) => { const q = el( 'p' ), a = el( 'a', name, 'pfeil' ); a.href = url; q.append( a ); karte.append( q ); } );
		if ( extra.adresse && jahr <= extra.bis ) { const q = el( 'p' ), a = el( 'a', `Alles zur Spielzeit ${ zeit( jahr ) }`, 'pfeil' ); a.href = extra.adresse.replace( '1970-71', zeit( jahr ).replace( '/', '-' ) ); q.append( a ); karte.append( q ); }
		regler.setAttribute( 'aria-valuetext', `${ zeit( jahr ) }, Platz ${ platz }${ liga === 2 ? ' in der zweiten Liga' : '' }` );
	};
	regler.hidden = false;
	regler.addEventListener( 'input', () => { hole().then( () => zeige( +regler.value ), () => {} ); zeige( +regler.value ); } );
	regler.addEventListener( 'pointermove', ( e ) => {
		if ( e.pointerType !== 'mouse' ) return;
		const r = regler.getBoundingClientRect(), i = Math.max( 0, Math.min( saeulen.length - 1, Math.floor( ( e.clientX - r.left ) / r.width * saeulen.length ) ) );
		if ( +regler.value !== i ) { regler.value = i; regler.dispatchEvent( new Event( 'input' ) ); }
	} );

	/* ---------- Datum ---------- */
	const hinweis = el( 'span', 'Danach geht es von selbst ins nächste Feld.' );
	hinweis.id = 'g-weiter';
	hinweis.hidden = true;
	form.append( hinweis );
	const melde = ( text = '', falsch = [] ) => {
		fehler.textContent = text;
		felder.forEach( ( f, i ) => {
			f.removeAttribute( 'aria-invalid' );
			if ( falsch.includes( f ) ) f.setAttribute( 'aria-invalid', 'true' );
			const dazu = [ falsch.includes( f ) && fehler.id, i < 2 && hinweis.id ].filter( Boolean ).join( ' ' );
			if ( dazu ) f.setAttribute( 'aria-describedby', dazu ); else f.removeAttribute( 'aria-describedby' );
		} );
	};
	melde();
	let sprung = 0;
	felder.forEach( ( f, i ) => {
		f.addEventListener( 'input', () => {
			f.value = f.value.replace( /\D/g, '' );
			sprung = 0;
			// Zwei Ziffern sind voll, eine 4 beim Tag oder eine 2 beim Monat auch. Dann geht es ins nächste Feld.
			if ( i < 2 && ( f.value.length === 2 || +f.value > ( i ? 1 : 3 ) ) && document.activeElement === f ) { felder[ i + 1 ].focus(); sprung = Date.now(); }
		} );
		// Wer aus Gewohnheit gleich danach die Tabulatortaste drückt, soll das Feld nicht überspringen.
		f.addEventListener( 'keydown', ( t ) => {
			if ( t.key === 'Tab' && ! t.shiftKey && ! f.value && Date.now() - sprung < 1500 ) t.preventDefault();
			sprung = 0;
		} );
	} );
	const lies = () => {
		let [ t, m, j ] = felder.map( ( f ) => +f.value );
		if ( felder.some( ( f ) => ! f.value ) ) return 'Bitte Tag, Monat und Jahr eintragen.';
		if ( felder[ 2 ].value.length < 3 ) { j += j <= new Date().getFullYear() % 100 ? 2000 : 1900; felder[ 2 ].value = j; }
		const d = new Date( j, m - 1, t );
		if ( j < 1900 || ! t || ! m || d.getMonth() !== m - 1 || d.getDate() !== t ) return 'Dieses Datum gibt es nicht.';
		return d > new Date() ? 'Das liegt noch vor uns. Wo Gladbach dann steht, wüssten wir auch gern.' : j * 10000 + m * 100 + t;
	};

	const ergebnis = ( tag ) => {
		const sp = daten.spiele, erstes = sp[ 0 ], letztes = sp[ sp.length - 1 ], dl = $( 'dl', aus ), h = $( 'h2', aus ), gz = $( '.geburt__zahl', aus ), seit = $( '.geburt__seit', aus );
		const zeile = ( was, text, mehr, url, kopf ) => { const d = el( 'div' ), dd = el( 'dd' ), b = el( 'b', url ? '' : text ); if ( url ) { const a = el( 'a', text ); a.href = url; b.append( a ); } if ( kopf ) { d.className = 'hat-gesicht'; dd.append( kopf ); } dd.append( b ); if ( mehr ) dd.append( el( 'span', mehr ) ); d.append( el( 'dt', was ), dd ); dl.append( d ); };
		const spiel = ( was, s ) => zeile( was, satz( s ), `${ s[ 6 ] ? `${ s[ 6 ] }, ` : '' }${ s[ 0 ] < 0 ? 'im ' : '' }${ datum( Math.abs( s[ 0 ] ), s[ 0 ] > 0 ) }${ s[ 5 ] ? ( s[ 6 ] ? `. Gladbachs ${ s[ 5 ] }` :  /\d/.test( s[ 5 ] ) ? `. Gladbachs Tore: ${ tore( s[ 5 ] ) }` : `, ${ s[ 5 ] }` ) : '' }`, zettel( s ) );
		dl.replaceChildren(); seit.replaceChildren(); gz.textContent = '';
		let kurz = '', stelle = -1;
		fehlt = false;
		extra.titel.filter( ( t ) => t[ 0 ] === tag ).forEach( ( t ) => zeile( 'An genau diesem Tag', `Gladbach wurde ${ t[ 1 ] === 'Meister' ? 'Deutscher Meister' : t[ 1 ] }` ) );
		const alle = sp.concat( extra.laufend ), jedes = alle.concat( extra.pokal ).sort( ( a, b ) => Math.abs( a[ 0 ] ) - Math.abs( b[ 0 ] ) );
		const vor = jedes.filter( ( s ) => Math.abs( s[ 0 ] ) <= tag ).pop(), nach = jedes.find( ( s ) => Math.abs( s[ 0 ] ) > tag );
		if ( ! vor ) {
			const jahre = Math.floor( ( erstes[ 0 ] - tag ) / 10000 );
			h.textContent = `Am ${ datum( tag ) } war Gladbach noch nicht in der Bundesliga`;
			spiel( 'Das erste Bundesligaspiel', erstes );
			if ( jahre > 0 ) zeile( 'Dein Alter damals', jahre === 1 ? 'ein Jahr' : `${ WORT[ jahre ] || jahre } Jahre` );
			kurz = 'Als ich geboren wurde, war Gladbach noch gar nicht in der Bundesliga. Und bei dir?';
		} else {
			const jahr = saisonVon( tag ), z = extra.zeiten.find( ( x ) => x[ 0 ] === jahr ), l = extra.zeiten.at( -1 ), neu = tag >= extra.start && jahr === l[ 0 ], folge = daten.stand[ jahr ] || [], stand = folge.filter( ( x ) => x[ 0 ] <= tag ).pop();
			const ende = Math.max( 0, ...sp.filter( ( s ) => saisonVon( Math.abs( s[ 0 ] ) ) === jahr ).map( ( s ) => Math.abs( s[ 0 ] ) ) );
			const vorbei = ! stand || tag >= ende, zv = neu ? l : vorbei ? extra.zeiten.find( ( x ) => x[ 0 ] === ( stand ? jahr : jahr - 1 ) ) : z;
			// Fehlt die Saison noch im Archiv, sagt die Seite das. Der Juli danach ist sicher Sommerpause.
			fehlt = ! neu && ( ! zv || ( ! z && tag % 10000 > 731 ) || ( ! z && tag % 10000 < 701 ) );
			const liga = zv?.[ 1 ] === 2 ? ' in der zweiten Liga' : '';
			// Nach dem letzten Ligaspieltag kann noch ein Finale kommen, und im August beginnt der Pokal vor der Liga. Beides ist keine Sommerpause.
			const spaeter = jedes.some( ( s ) => Math.abs( s[ 0 ] ) >= tag && saisonVon( Math.abs( s[ 0 ] ) ) === jahr ), schon = jedes.some( ( s ) => Math.abs( s[ 0 ] ) <= tag && saisonVon( Math.abs( s[ 0 ] ) ) === jahr );
			const klasse = ( x ) => x?.[ 1 ] === 2 ? 'zweite Liga' : 'Bundesliga', rang = zv?.[ 9 ].includes( 'Meister' ) ? 'Deutscher Meister' : zv && RANG[ zv[ 2 ] ];
			if ( fehlt ) {
				h.textContent = `Für den ${ datum( tag ) } fehlt uns gerade der Tabellenplatz`;
			} else if ( neu && ! l[ 10 ] ) {
				gz.textContent = l[ 2 ];
				h.textContent = `Am ${ datum( tag ) } lief die Saison ${ zeit( jahr ) }. Gladbach wurde am Ende ${ l[ 9 ].includes( 'Meister' ) ? 'Deutscher Meister' : RANG[ l[ 2 ] ] + liga }`;
				kurz = `Als ich geboren wurde, lief die Saison ${ zeit( jahr ) }. Gladbach landete am Ende${ liga } auf Platz ${ l[ 2 ] }. Und bei dir?`;
				stelle = extra.zeiten.length - 1;
			} else if ( neu ) {
				gz.textContent = l[ 2 ];
				h.textContent = `Diese Saison läuft noch. Gerade steht Gladbach auf Platz ${ l[ 2 ] }`;
				kurz = `Gladbach steht gerade auf Platz ${ l[ 2 ] }. Wo stand die Mannschaft, als du geboren wurdest?`;
				stelle = extra.zeiten.length - 1;
			} else if ( vorbei ) {
				gz.textContent = zv[ 2 ];
				const davor = `Die Saison ${ zeit( zv[ 0 ] ) } hatte Gladbach auf Platz ${ zv[ 2 ] }${ liga } beendet`;
				h.textContent = stand && spaeter ? `Am ${ datum( tag ) } war die ${ klasse( zv ) } schon vorbei. Gladbach war ${ rang }` : `Am ${ datum( tag ) } ${ ! stand && schon ? `hatte die ${ klasse( z ) } für Gladbach noch nicht begonnen` : 'war Sommerpause' }. ${ davor }`;
				kurz = `Als ich geboren wurde, hatte Gladbach die Saison gerade auf Platz ${ zv[ 2 ] }${ liga } beendet. Und bei dir?`;
				stelle = extra.zeiten.indexOf( zv );
				if ( tag === ende ) h.textContent = `Am ${ datum( tag ) } war der letzte Spieltag. Gladbach wurde ${ rang === 'Deutscher Meister' ? rang : `am Ende ${ rang }${ liga }` }`;
			} else {
				const p = stand.slice( 1 ), wo = p.length > 1 ? `Platz ${ p[ 0 ] } oder ${ p[ 1 ] }` : `Platz ${ p[ 0 ] }`;
				gz.textContent = p.join( '/' );
				h.textContent = `Am ${ datum( tag ) } stand Gladbach${ liga } auf ${ wo }`;
				kurz = `Als ich geboren wurde, stand Gladbach${ liga } auf ${ wo }. Und bei dir?`;
				stelle = extra.zeiten.indexOf( zv );
			}
			if ( Math.abs( vor[ 0 ] ) === tag ) spiel( 'Das Spiel an diesem Tag', vor ); else spiel( 'Das letzte Spiel davor', vor );
			if ( nach ) spiel( 'Das nächste Spiel danach', nach );
			const trainer = extra.trainer.find( ( t ) => t[ 0 ] <= tag && ( ! t[ 1 ] || tag <= t[ 1 ] ) );
			if ( trainer ) zeile( 'Trainer an diesem Tag', trainer[ 2 ], '', trainer[ 3 ], gesicht( trainer[ 4 ], trainer[ 2 ].split( ' ' ).pop()[ 0 ] ) );
			if ( ! fehlt && ! neu && ! vorbei ) zeile( 'Am Saisonende', zv[ 9 ].includes( 'Meister' ) ? 'Deutscher Meister' : `Platz ${ zv[ 2 ] }${ zv[ 9 ].length ? ` und ${ zv[ 9 ].join( ' und ' ) }` : '' }`, `${ zv[ 8 ] } Punkte, ${ zv[ 6 ] }:${ zv[ 7 ] } Tore` );
			( extra.storys[ zv?.[ 0 ] ] || [] ).forEach( ( [ name, url ] ) => { const p = el( 'p' ), a = el( 'a', name, 'pfeil' ); p.append( 'Aus dieser Spielzeit erzählen wir: ', a ); a.href = url; seit.append( p ); } );
		}
		const abend = extra.abende[ tag ] || ( vor && extra.abende[ vor[ 0 ] ] );
		if ( abend && ! [ ...seit.querySelectorAll( 'a' ) ].some( ( a ) => a.textContent === abend[ 0 ] ) ) { const p = el( 'p' ), a = el( 'a', abend[ 0 ], 'pfeil' ); p.append( 'Ein großer Abend: ', a ); a.href = abend[ 1 ]; seit.append( p ); }
		/* Wer am selben Tag Geburtstag hat. Kommt keine Liste an, fehlt die Zeile. */
		const tm = `${ tag % 100 }.\u00a0${ MONATE[ Math.floor( tag / 100 ) % 100 - 1 ] }`, leute = extra.leute[ String( tag % 10000 ).padStart( 4, '0' ) ] || [];
		if ( Object.keys( extra.leute ).length ) {
			const d = el( 'div' ), dd = el( 'dd' );
			leute.forEach( ( [ name, url, geboren, zeiten, stelle, buchstabe ] ) => {
				const p = el( 'p' ), a = el( 'a', name );
				a.href = url;
				p.append( gesicht( stelle, buchstabe ), a, el( 'span', geboren === tag ? `genau am selben Tag geboren, in Gladbach ${ zeiten }` : `Jahrgang ${ Math.floor( geboren / 10000 ) }, in Gladbach ${ zeiten }` ) );
				dd.append( p );
			} );
			if ( ! leute.length ) dd.append( el( 'b', 'Noch keiner' ), el( 'span', `Wir kennen den Geburtstag von ${ zahl( Object.values( extra.leute ).flat().length ) } Gladbachern, der ${ tm } ist nicht dabei. Die Stelle ist frei.` ) );
			d.className = 'geburt__leute';
			d.append( el( 'dt', leute.length > 1 ? 'Mit dir haben Geburtstag' : 'Mit dir hat Geburtstag' ), dd );
			dl.append( d );
		}
		/* Was seitdem war */
		const danach = sp.filter( ( s ) => Math.abs( s[ 0 ] ) > tag ), siege = danach.filter( ( s ) => s[ 3 ] > s[ 4 ] ).length, titel = extra.titel.filter( ( t ) => t[ 0 ] >= tag );
		if ( danach.length > 30 ) {
			const m = titel.filter( ( t ) => t[ 1 ] === 'Meister' ).length, andere = titel.filter( ( t ) => t[ 1 ] !== 'Meister' ).map( ( t ) => `${ t[ 1 ] } ${ Math.floor( t[ 0 ] / 10000 ) }` );
			const liste = [ m === 1 ? 'eine Meisterschaft' : m ? `${ WORT[ m ] } Meisterschaften` : '', ...andere ].filter( Boolean ), text = liste.length > 1 ? `${ liste.slice( 0, -1 ).join( ', ' ) } und ${ liste.at( -1 ) }` : liste[ 0 ];
			seit.append( el( 'p', `Seitdem hat Gladbach bis zum Sommer ${ Math.floor( Math.abs( letztes[ 0 ] ) / 10000 ) } genau ${ zahl( danach.length ) } Ligaspiele gemacht und ${ zahl( siege ) } davon gewonnen. ${ text ? `Titel in deiner Zeit: ${ text.replace( /-/g, '-\u2060' ) }.` : 'Ein großer Titel war seitdem nicht dabei. Du bist trotzdem hier.' }` ) );
		}
		/* Derselbe Kalendertag in allen Jahren */
		const gleich = alle.filter( ( s ) => s[ 0 ] > 0 && s[ 0 ] % 10000 === tag % 10000 ).reverse();
		if ( gleich.length ) {
			const b = [ gleich.filter( ( s ) => s[ 3 ] > s[ 4 ] ).length, gleich.filter( ( s ) => s[ 3 ] === s[ 4 ] ).length, gleich.filter( ( s ) => s[ 3 ] < s[ 4 ] ).length ];
			const d = el( 'details' ), ul = el( 'ul' );
			d.append( el( 'summary', `An einem ${ tm } spielte Gladbach ${ gleich.length === 1 ? 'einmal' : `${ WORT[ gleich.length ] || `${ gleich.length }-\u2060` }mal` } in der Liga: ${ [ b[ 0 ] && menge( b[ 0 ], 'ein Sieg', 'Siege' ), b[ 1 ] && menge( b[ 1 ], 'ein Remis', 'Remis' ), b[ 2 ] && menge( b[ 2 ], 'eine Niederlage', 'Niederlagen' ) ].filter( Boolean ).join( ', ' ) }` ), ul );
			gleich.forEach( ( s ) => { const li = el( 'li' ); li.append( el( 'b', String( Math.floor( s[ 0 ] / 10000 ) ) ), ` ${ satz( s ) }` ); ul.append( li ); } );
			seit.append( d );
		} else seit.append( el( 'p', `An einem ${ tm } hat Gladbach noch nie in der Liga gespielt${ jedes.some( ( s ) => s[ 0 ] > 0 && s[ 0 ] % 10000 === tag % 10000 ) ? ', wohl aber im Pokal oder Europapokal.' : tag % 10000 > 600 && tag % 10000 < 810 ? '. Im Sommer hat man den Geburtstag für sich.' : '. Da ist Winterpause.' }` ) );
		teilen.dataset.text = kurz;
		teilen.hidden = fehlt;
		const letztes1 = vor && `${ Math.abs( vor[ 0 ] ) === tag ? 'Das Spiel an dem Tag' : 'Das Spiel davor' }: ${ satz( vor ).replace( ' zu Hause', '' ).replace( ' auswärts', '' ) }`;
		karteK = {
			ueber: stelle < 0 ? 'Ich war schon da, als Gladbach in die Bundesliga kam' : kurz.startsWith( 'Als' ) ? kurz.replace( /( gerade)? auf Platz.*$/, ( _, g ) => g ? ' gerade beendet, auf Platz' : ' auf Platz' ) : 'Gladbach steht gerade auf Platz',
			zahl: stelle < 0 ? '1965' : gz.textContent,
			satz: stelle < 0 ? `Das erste Spiel: ${ satz( erstes ).replace( ' auswärts', '' ) }` : letztes1,
			grafikHoehe: 280,
			grafik: ( c, b, h, f ) => {
				const n = extra.zeiten.length, w = b / n;
				h -= 48;
				extra.zeiten.forEach( ( z, i ) => {
					const y = z[ 1 ] === 2 ? h * .04 : h * ( 19.5 - z[ 2 ] ) / 18.5;
					c.fillStyle = i === stelle ? f.WEISS : z[ 9 ].includes( 'Meister' ) ? f.GRUEN : f.DUMPF;
					c.fillRect( i * w, h - y, w - 3, y );
					if ( i === stelle ) { c.font = '600 32px Instrument'; c.textAlign = i > n - 5 ? 'right' : i < 4 ? 'left' : 'center'; c.fillText( zeit( z[ 0 ] ), i > n - 5 ? b : i < 4 ? 0 : i * w + w / 2, h + 42 ); c.textAlign = 'left'; }
				} );
				c.fillStyle = f.WEISS; c.fillRect( 0, h, b, 3 );
			},
			text: kurz, datei: 'gladbach-geburtstag',
		};
		du.hidden = stelle < 0;
		if ( stelle >= 0 ) { du.style.setProperty( '--i', stelle ); regler.value = stelle; zeige( stelle ); }
		aus.hidden = false;
		h.focus( { preventScroll: true } );
		aus.scrollIntoView( { block: 'start', behavior: ruhig ? 'auto' : 'smooth' } );
	};
	form.addEventListener( 'submit', ( e ) => {
		e.preventDefault();
		const tag = lies();
		const leer = felder.filter( ( f ) => ! f.value );
		melde( typeof tag === 'string' ? tag : '', typeof tag === 'string' ? ( leer.length ? leer : felder ) : [] );
		if ( typeof tag === 'string' ) { aus.hidden = du.hidden = true; ( felder.find( ( f ) => ! f.value ) || felder[ 0 ] ).focus(); return; }
		holeBogen();
		hole().then( () => ergebnis( tag ), () => { fehler.textContent = 'Die Spiele ließen sich gerade nicht laden. Versuch es bitte noch einmal.'; } );
	} );

	/* ---------- Teilen ---------- */
	const teilen = $( '[data-teilen]' ), meldung = teilen.nextElementSibling;
	teilen.hidden = false;
	teilen.addEventListener( 'click', async () => {
		if ( await window.dctBild?.( karteK ) ) return;
		const url = document.querySelector( 'link[rel="canonical"]' )?.href || location.origin + location.pathname, text = teilen.dataset.text;
		try {
			if ( navigator.share && matchMedia( '(pointer:coarse)' ).matches ) await navigator.share( { text, url } );
			else { await navigator.clipboard.writeText( `${ text } ${ url }` ); meldung.textContent = 'Text und Link sind kopiert.'; }
		} catch ( e ) { if ( e?.name !== 'AbortError' ) meldung.textContent = url; }
	} );
	form.addEventListener( 'focusin', () => { hole().catch( () => {} ); }, { once: true } );
	main.classList.add( 'ist-bereit' );
} )();
