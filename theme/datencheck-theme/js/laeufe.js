/* Spielt den Rest der Saison im Browser durch, Zahl für Zahl wie inc/prognose.php. fest: Spiel → Ausgang (0 Heimsieg, 1 Remis, 2 Auswärtssieg). Rechnet in Häppchen, damit die Seite bedienbar bleibt. */
window.dctLaeufe = ( () => {
	let auftrag = 0;
	/* Ohne Daten bricht der Aufruf nur eine laufende Rechnung ab. */
	return ( d, fest, fertig ) => {
		const meiner = ++auftrag;
		if ( ! d ) return;
		const n = d.start.length, M = 2147483647, ab = n - 1, minus = d.streu * d.streu / 2;
		const angriff = new Float64Array( n ), abwehr = new Float64Array( n ), stand = new Float64Array( n );
		const wahl = d.rest.map( ( _, i ) => fest.has( i ) ? fest.get( i ) : -1 );
		let z = 20250827, unten = 0, relegation = 0, punkte = 0, l = 0;
		const tore = ( soll ) => {
			z = z * 48271 % M;
			const u = z / M;
			let p = Math.exp( -soll ), s = p, x = 0;
			while ( u > s && x < 12 ) { x++; p *= soll / x; s += p; }
			return x;
		};
		const teil = () => {
			if ( meiner !== auftrag ) return;
			const ende = Math.min( d.laeufe, l + 1000 );
			for ( ; l < ende; l++ ) {
				for ( let i = 0; i < n; i++ ) {
					z = z * 48271 % M;
					const r = d.streu * Math.sqrt( -2 * Math.log( z / M ) );
					z = z * 48271 % M;
					const w = 2 * Math.PI * z / M;
					angriff[ i ] = Math.exp( r * Math.cos( w ) - minus );
					abwehr[ i ] = Math.exp( r * Math.sin( w ) - minus );
				}
				stand.set( d.start );
				for ( let m = 0; m < d.rest.length; m++ ) {
					const [ h, a, eins, zwei ] = d.rest[ m ];
					let x = tore( eins * angriff[ h ] * abwehr[ a ] ), y = tore( zwei * angriff[ a ] * abwehr[ h ] );
					if ( wahl[ m ] === 0 ) x = Math.max( x, y + 1 ); else if ( wahl[ m ] === 2 ) y = Math.max( y, x + 1 ); else if ( wahl[ m ] === 1 ) x = y = Math.min( x, y );
					stand[ h ] += ( x > y ? 3e6 : x === y ? 1e6 : 0 ) + ( x - y ) * 1000 + x;
					stand[ a ] += ( y > x ? 3e6 : x === y ? 1e6 : 0 ) + ( y - x ) * 1000 + y;
				}
				const wir = stand[ d.wir ];
				let davor = 0;
				for ( let i = 0; i < n; i++ ) if ( stand[ i ] > wir ) davor++;
				if ( davor >= ab - 1 ) unten++; else if ( davor === ab - 2 ) relegation++;
				punkte += Math.floor( ( wir + 5e5 ) / 1e6 );
			}
			if ( l < d.laeufe ) setTimeout( teil ); else fertig( unten / l, relegation / l, punkte / l );
		};
		teil();
	};
} )();
