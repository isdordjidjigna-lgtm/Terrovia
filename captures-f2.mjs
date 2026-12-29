// Captures F2 : pages des espaces acheteur/producteur aux 3 largeurs.
// Une seule session par rôle (le throttle /connexion est de 6/min).
import { chromium } from 'playwright';
import { mkdirSync } from 'fs';

const BASE = 'http://localhost:8000';
mkdirSync('docs/captures', { recursive: true });

async function login(page, identifiant, mdp) {
    await page.goto(BASE + '/connexion');
    await page.fill('input[name="identifiant"]', identifiant);
    await page.fill('input[name="mot_de_passe"]', mdp);
    await page.click('button[type="submit"]');
    await page.waitForURL('**/profil', { timeout: 120000 });
}

const pages = [
    // [nom, chemin, rôle]
    ['espace-acheteur', '/espace/acheteur', 'acheteur'],
    ['mes-commandes', '/mes-commandes', 'acheteur'],
    ['commande-nouvelle', '/commande/nouvelle/1', 'acheteur'],
    ['mes-besoins', '/mes-besoins', 'acheteur'],
    ['notifications', '/notifications', 'acheteur'],
    ['espace-producteur', '/espace/producteur', 'producteur'],
    ['mes-annonces', '/mes-annonces', 'producteur'],
    ['annonce-nouvelle', '/mes-annonces/nouvelle', 'producteur'],
    ['demandes', '/demandes', 'producteur'],
    ['besoins-achat', '/besoins-achat', 'producteur'],
    ['mes-propositions', '/mes-propositions', 'producteur'],
];

const widths = [1440, 834, 390];
const browser = await chromium.launch({ channel: 'msedge' });
const sessions = {};

for (const role of ['acheteur', 'producteur']) {
    const ctx = await browser.newContext({ viewport: { width: 1440, height: 900 } });
    const page = await ctx.newPage();
    await login(page,
        role === 'acheteur' ? 'acheteur1@terrovia.tg' : 'producteur1@terrovia.tg',
        role === 'acheteur' ? 'Acheteur2026!' : 'Producteur2026!');
    sessions[role] = { ctx, page };
    console.log('connecté:', role);
}

for (const [name, path, role] of pages) {
    const { page } = sessions[role];
    for (const w of widths) {
        await page.setViewportSize({ width: w, height: 900 });
        try {
            await page.goto(BASE + path, { waitUntil: 'networkidle', timeout: 120000 });
            await page.waitForTimeout(1500); // fetch /api
            await page.screenshot({ path: `docs/captures/${name}-${w}.png`, fullPage: true });
            console.log(`OK ${name}-${w}`);
        } catch (e) {
            console.log(`FAIL ${name}-${w}: ${e.message.split('\n')[0]}`);
        }
    }
}
for (const s of Object.values(sessions)) await s.ctx.close();
await browser.close();
