// Prüft den Besucherzähler mit einem echten Chrome: Seiten, die der Browser nur auf Vorrat holt, zählen erst, wenn jemand sie öffnet.
// Aufruf: BASIS=http://127.0.0.1:8099 node test/plugin/zaehler.mjs <ordner der testwebsite>
import { createRequire } from 'node:module';
import { execFileSync } from 'node:child_process';
const { chromium, devices } = createRequire(import.meta.url)('playwright');
const basis = process.env.BASIS || 'http://127.0.0.1:8099', ordner = process.argv[2];
let fehler = 0;
const gleich = (name, ist, soll) => { const gut = JSON.stringify(ist) === JSON.stringify(soll); if (!gut) fehler++; console.log(gut ? 'OK   ' : 'FEHL ', name, gut ? '' : `\n      ist:  ${JSON.stringify(ist)}\n      soll: ${JSON.stringify(soll)}`); };
const php = (code) => execFileSync('php', ['-d', 'display_errors=0', '-r', `$_SERVER['HTTP_HOST'] = '127.0.0.1:8099'; require '${ordner}/wp-load.php'; require_once DCW_DIR . 'inc/zaehler-seite.php'; remove_all_filters( 'pre_update_option_dcw_zaehler' ); global $wpdb; $t = dcw_zl_tabelle(); ${code}`], { encoding: 'utf8' });
const alt = php(`echo wp_json_encode( array( get_option( 'dcw_zaehler' ), get_option( 'dcw_speicher' ), get_option( 'dcw_start' ) ) );`);
php(`dcw_zl_tabelle_anlegen(); delete_option( 'dcw_start' ); update_option( 'dcw_zaehler', array( 'an' => 1, 'seit' => '2027-01-01', 'schluessel' => 'nurfuertests' ) ); set_transient( 'doing_cron', sprintf( '%.22F', microtime( true ) + 240 ) );`);
const warte = (ms) => new Promise((r) => setTimeout(r, ms));
const stand = async () => { await warte(500); return JSON.parse(php(`$a = array(); foreach ( $wpdb->get_results( "SELECT art, wert, zahl FROM $t WHERE art <> 'p' ORDER BY art, wert" ) as $z ) { $a[ $z->art . ' ' . $z->wert ] = (int) $z->zahl; } echo wp_json_encode( (object) $a );`)); };

const browser = await chromium.launch();
// Chrome ohne Fenster nennt sich „HeadlessChrome“ und würde als Programm gelten.
const wer = (await (await browser.newPage()).evaluate(() => navigator.userAgent)).replace('Headless', '');
for (const speicher of ['0', '1']) {
	const wie = speicher === '1' ? 'mit Speicher' : 'ohne Speicher';
	php(`$wpdb->query( "DELETE FROM $t" ); update_option( 'dcw_speicher', '${speicher}' );`);
	const fenster = await browser.newContext({ userAgent: wer, viewport: { width: 1280, height: 800 } });
	const seite = await fenster.newPage();
	const anfragen = [];
	seite.on('request', (a) => { if (a.url().includes('dcw_zaehler')) anfragen.push(a.method()); });
	await seite.goto(basis + '/');
	gleich(`${wie}: Startseite geöffnet`, await stand(), { 'h ': 1, 's /': 1 });

	// Der Zeiger steht auf dem Link: Chrome holt die Seite auf Vorrat. Kein Klick, kein Aufruf.
	const link = seite.locator('header a[href$="/saison/"], nav a[href$="/saison/"]').locator('visible=true').first();
	await link.hover();
	await warte(1500);
	gleich(`${wie}: nur mit dem Zeiger berührt`, await stand(), { 'h ': 1, 's /': 1 });
	await link.click();
	await seite.waitForURL('**/saison/');
	await seite.waitForLoadState('load');
	const vorrat = await seite.evaluate(() => performance.getEntriesByType('navigation')[0].deliveryType);
	gleich(`${wie}: angeklickt zählt genau einmal (geholt: ${vorrat || 'normal'})`, await stand(), { 'h ': 1, 's /': 1, 's /saison/': 1 });
	gleich(`${wie}: die Meldung kam nur, wenn die Seite auf Vorrat da war`, anfragen.length, vorrat === 'navigational-prefetch' ? 1 : 0);
	await seite.reload();
	gleich(`${wie}: neu geladen ist ein Aufruf mehr`, (await stand())['s /saison/'], 2);
	gleich(`${wie}: nichts im Browser abgelegt`, [(await fenster.cookies()).length, await seite.evaluate(() => Object.keys(localStorage).concat(Object.keys(sessionStorage)))], [0, []]);
	await fenster.close();

	// Ohne JavaScript und mit Do Not Track.
	const ohne = await browser.newContext({ userAgent: wer, javaScriptEnabled: false });
	await (await ohne.newPage()).goto(basis + '/saison/');
	gleich(`${wie}: zählt auch ohne JavaScript`, (await stand())['s /saison/'], 3);
	await ohne.close();
	const nicht = await browser.newContext({ userAgent: wer, extraHTTPHeaders: { DNT: '1' } });
	await (await nicht.newPage()).goto(basis + '/saison/');
	gleich(`${wie}: Do Not Track`, (await stand())['s /saison/'], 3);
	await nicht.close();
	const handy = await browser.newContext({ ...devices['Pixel 7'] });
	await (await handy.newPage()).goto(basis + '/saison/', { referer: 'https://www.google.com/' });
	gleich(`${wie}: Handy über Google`, [(await stand())['s /saison/'], (await stand())['h Google']], [4, 1]);
	await handy.close();
}
php(`$wpdb->query( "DELETE FROM $t" ); list( $z, $s, $h ) = json_decode( '${alt}', true ); foreach ( array( 'dcw_zaehler' => $z, 'dcw_speicher' => $s, 'dcw_start' => $h ) as $o => $w ) { false === $w ? delete_option( $o ) : update_option( $o, $w ); } delete_transient( 'doing_cron' );`);
await browser.close();
console.log(fehler ? `${fehler} Fehler` : 'Alles in Ordnung');
process.exit(fehler ? 1 : 0);
