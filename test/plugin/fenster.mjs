// Prüft im Browser: Das Cookie-Fenster passt auf kleine Bildschirme, und das Inhaltsverzeichnis markiert das richtige Kapitel.
// Aufruf: BASIS=http://127.0.0.1:8099 node test/plugin/fenster.mjs
import { createRequire } from 'node:module';
const { chromium } = createRequire(import.meta.url)('playwright');
const basis = process.env.BASIS || 'http://127.0.0.1:8099';
const browser = await chromium.launch();
let fehler = 0;
const gleich = (name, gut, info = '') => { if (!gut) fehler++; console.log(gut ? 'OK   ' : 'FEHL ', name, gut ? '' : JSON.stringify(info)); };

for (const [width, height] of [[320, 568], [360, 640], [390, 844], [667, 375], [768, 1024], [1280, 720]]) {
	const seite = await browser.newPage({ viewport: { width, height } });
	await seite.goto(basis + '/ueber/');
	await seite.locator('.dcw-einwilligung-oeffnen').first().click();
	const kasten = seite.locator('.dcw-einwilligung__innen');
	const b = await kasten.boundingBox();
	gleich(`${width}x${height}: Fenster ganz im Bild`, b && b.x >= 0 && b.y >= 0 && b.x + b.width <= width && b.y + b.height <= height, b);
	const titel = await seite.locator('#dcw-ew-titel').boundingBox();
	gleich(`${width}x${height}: Titel sichtbar`, titel && titel.y >= 0, titel);
	for (const wahl of ['alle', 'notwendig', 'speichern']) {
		const k = await seite.locator(`[data-dcw-wahl="${wahl}"]`).boundingBox();
		gleich(`${width}x${height}: Knopf ${wahl} sichtbar`, k && k.y >= 0 && k.y + k.height <= height, k);
	}
	gleich(`${width}x${height}: Hinweis zu den USA nur einmal`, ((await kasten.innerText()).match(/USA/g) || []).length === 1);
	if (process.env.BILDER) await seite.screenshot({ path: `${process.env.BILDER}/fenster-${width}x${height}.png` });
	await seite.locator('[data-dcw-wahl="notwendig"]').click();
	gleich(`${width}x${height}: Fenster geht zu`, await kasten.isHidden());
	await seite.close();
}

const seite = await browser.newPage({ viewport: { width: 1280, height: 800 } });
await seite.goto(basis + '/zweikaempfe/');
// Eigene Seite aus erfundenen Kapiteln, damit der Test nicht von der Länge der Testtexte abhängt.
await seite.evaluate(() => {
	document.querySelector('main').innerHTML = '<nav class="dcw-toc">' + [1, 2, 3, 4].map((n) => `<a href="#k${n}">${n}</a>`).join('') + '</nav><div class="entry-content">' + [1, 2, 3, 4].map((n) => `<h2 id="k${n}">Kapitel ${n}</h2><div style="height:1400px"></div>`).join('') + '</div>';
});
await seite.addScriptTag({ url: basis + '/wp-content/plugins/datencheck-werkzeuge/assets/frontend.js' });
const aktiv = async (id, versatz) => {
	await seite.evaluate(([i, v]) => { const h = document.getElementById(i); window.scrollTo({ top: h.getBoundingClientRect().top + scrollY + v, behavior: 'instant' }); }, [id, versatz]);
	await seite.waitForTimeout(150);
	return seite.evaluate(() => [...document.querySelectorAll('.dcw-toc .ist-aktiv')].map((a) => a.hash).join());
};
gleich('Beim Runterscrollen ist Kapitel 3 markiert', (await aktiv('k3', 50)) === '#k3');
const hoch = await aktiv('k3', -700);
gleich('Beim Hochscrollen ist wieder Kapitel 2 markiert', hoch === '#k2', hoch);
await browser.close();
console.log(`${fehler} Fehler`);
process.exit(fehler ? 1 : 0);
