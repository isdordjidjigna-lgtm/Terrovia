// Captures F3 : pages admin aux 3 largeurs (une session admin).
import { chromium } from 'playwright';
import { mkdirSync } from 'fs';

const BASE = 'http://localhost:8000';
mkdirSync('docs/captures', { recursive: true });

const pages = [
    ['admin-tableau-de-bord', '/admin'],
    ['admin-utilisateurs', '/admin/utilisateurs'],
    ['admin-annonces', '/admin/annonces'],
    ['admin-moderation', '/admin/moderation'],
    ['admin-commandes', '/admin/commandes'],
    ['admin-journal', '/admin/journal'],
    ['admin-stocks', '/admin/stocks'],
];
const widths = [1440, 834, 390];

const browser = await chromium.launch({ channel: 'msedge' });
const ctx = await browser.newContext({ viewport: { width: 1440, height: 900 } });
const page = await ctx.newPage();

await page.goto(BASE + '/connexion');
await page.fill('input[name="identifiant"]', 'admin@terrovia.tg');
await page.fill('input[name="mot_de_passe"]', 'Admin2026!');
await page.click('button[type="submit"]');
await page.waitForURL('**/profil', { timeout: 120000 });
console.log('connecté: admin');

// Page détail annonce admin (id 1 existe dans la démo)
for (const w of widths) {
    await page.setViewportSize({ width: w, height: 900 });
    try {
        await page.goto(BASE + '/admin/annonces/1', { waitUntil: 'networkidle', timeout: 120000 });
        await page.waitForTimeout(1500);
        await page.screenshot({ path: `docs/captures/admin-annonce-detail-${w}.png`, fullPage: true });
        console.log(`OK admin-annonce-detail-${w}`);
    } catch (e) { console.log(`FAIL admin-annonce-detail-${w}: ${e.message.split('\n')[0]}`); }
}

for (const [name, path] of pages) {
    for (const w of widths) {
        await page.setViewportSize({ width: w, height: 900 });
        try {
            await page.goto(BASE + path, { waitUntil: 'networkidle', timeout: 120000 });
            await page.waitForTimeout(1500);
            await page.screenshot({ path: `docs/captures/${name}-${w}.png`, fullPage: true });
            console.log(`OK ${name}-${w}`);
        } catch (e) {
            console.log(`FAIL ${name}-${w}: ${e.message.split('\n')[0]}`);
        }
    }
}
await ctx.close();
await browser.close();
