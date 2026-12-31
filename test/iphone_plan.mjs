// Wählt aus, welche iPhones und iPads in diesem Lauf drankommen, und gibt die Liste für GitHub aus.
// Aufruf: node test/iphone_plan.mjs auswahl|alles [Nummer des Laufs]
// GitHub gibt nur etwa fünf Macs auf einmal. „auswahl“ braucht genau fünf und ist nach rund 20 Minuten fertig.
// Welches Gerät welche Seiten bekommt, wandert von Lauf zu Lauf. Nach sechs Läufen war alles einmal dran. „alles“ läuft in der Nacht.
const [ , , umfang = 'auswahl', nr = '0' ] = process.argv, n = +nr;
// Die Nummern stehen in test/iphone.mjs: 0 großes iPhone, 1 normales, 2 kleines, 3 iPad mini, 4 iPad Pro.
const neu = ( geraet, teil ) => ( { name: `${ [ 'iPhone Pro Max', 'iPhone', 'iPhone klein', 'iPad mini', 'iPad Pro' ][ geraet ] }, Teil ${ teil }`, kurz: `${ geraet }-${ teil.replace( '/', 'von' ) }`, runner: 'macos-latest', geraet, teil, auswahl: '' } );
const ALT = [ { ios: '18', laden: '18.5', typ: 'iPhone-12-mini' }, { ios: '17', laden: '17.5', typ: 'iPhone-XR' }, { ios: '16', laden: '16.4', typ: 'iPhone-8' } ];
const alt = ( i, teil ) => ( { name: `iPhone mit iOS ${ ALT[ i ].ios }, Teil ${ teil }`, kurz: `ios${ ALT[ i ].ios }-${ teil.replace( '/', 'von' ) }`, runner: 'macos-15', teil, auswahl: 'alt', ...ALT[ i ] } );
const plan = 'alles' === umfang
	? [ 0, 1, 2, 3, 4 ].flatMap( g => [ neu( g, '1/2' ), neu( g, '2/2' ) ] ).concat( ALT.map( ( a, i ) => alt( i, '1/1' ) ) )
	: [ ...[ 0, 1, 2 ].map( g => neu( g, `${ ( g + n ) % 3 + 1 }/3` ) ), neu( 3 + n % 2, `${ ( n >> 1 ) % 2 + 1 }/2` ), alt( n % 3, `${ Math.floor( n / 3 ) % 2 + 1 }/2` ) ];
console.log( JSON.stringify( { include: plan } ) );
