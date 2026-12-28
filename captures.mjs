import { chromium } from 'playwright';
import { mkdirSync } from 'fs';

const BASE = 'http://localhost:8000';
mkdirSync('docs/captures', { recursive: true });

const pages = [
    ['accueil', '/'],
    ['catalogue', '/catalogue'],
    ['annonce', '/annonces/1'],
    ['producteur', null], // resolu via API
    ['connexion', '/connexion'],
    ['inscription', '/inscription'],
    ['profil', '/profil'],
];

// producteur id depuis l'API
const api = await fetch(BASE + '/api/annonces/1').then(r => r.json());
const producteurId = api.annonce.producteur_id ?? api.annonce.producteur?.id;
// l'API detail n'expose pas producteur_id : on le retrouve via la route modele
// (le Blade /annonces/1 contient le lien producteur)
const html = await fetch(BASE + '/annonces/1').then(r => r.text());
const m = html.match(/\/producteurs\/(\d+)/);
const prodUrl = '/producteurs/' + (m ? m[1] : '1');
pages[3][1] = prodUrl;

const widths = [1440, 834, 390];
const browser = await chromium.launch({ channel: 'msedge' });

for (const [name, path] of pages) {
    for (const w of widths) {
        const ctx = await browser.newContext({ viewport: { width: w, height: 900 } });
        const page = await ctx.newPage();
        try {
            if (name === 'profil') {
                // login via le formulaire web
                await page.goto(BASE + '/connexion');
                await page.fill('input[name="identifiant"]', 'acheteur1@terrovia.tg');
                await page.fill('input[name="mot_de_passe"]', 'Acheteur2026!');
                await page.click('button[type="submit"]');
                await page.waitForURL('**/profil');
                await page.waitForTimeout(800); // fetch /api/moi
            }
            await page.goto(BASE + path, { waitUntil: 'networkidle' });
            await page.waitForTimeout(600);
            await page.screenshot({ path: `docs/captures/${name}-${w}.png`, fullPage: true });
            console.log(`OK ${name}-${w}`);
        } catch (e) {
            console.log(`FAIL ${name}-${w}: ${e.message.split('\n')[0]}`);
        }
        await ctx.close();
    }
}
await browser.close();
