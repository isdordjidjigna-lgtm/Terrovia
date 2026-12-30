// Parcours F3 admin (Edge/Playwright) :
// admin suspend un compte avec motif → connexion refusée → réactivation → journal.
import { chromium } from 'playwright';

const BASE = 'http://localhost:8000';
const results = [];
const check = (nom, ok, detail = '') => {
    results.push([nom, ok]);
    console.log(`${ok ? 'PASS' : 'FAIL'} ${nom}${detail ? ' — ' + detail : ''}`);
};

async function login(page, identifiant, mdp) {
    await page.goto(BASE + '/connexion');
    await page.fill('input[name="identifiant"]', identifiant);
    await page.fill('input[name="mot_de_passe"]', mdp);
    await page.click('button[type="submit"]');
    await page.waitForURL('**/profil', { timeout: 120000 });
}

const browser = await chromium.launch({ channel: 'msedge' });
const ctx = await browser.newContext({ viewport: { width: 1440, height: 900 } });
const admin = await ctx.newPage();
admin.on('pageerror', e => console.log('[pageerror]', e.message.slice(0, 200)));

// ---------- Admin : suspension avec motif ----------
await login(admin, 'admin@terrovia.tg', 'Admin2026!');
check('connexion admin', true);

await admin.goto(BASE + '/admin/utilisateurs', { waitUntil: 'networkidle' });
await admin.waitForSelector('table tbody tr, ul li', { timeout: 120000 });

// Cherche le compte acheteur2 et le suspend
await admin.fill('input[type="search"]', 'acheteur2');
await admin.click('button:has-text("Filtrer")');
await admin.waitForTimeout(4000);
const suspendBtn = admin.locator('button:has-text("Suspendre")').first();
check('bouton suspendre présent', await suspendBtn.count() > 0);
await suspendBtn.click();
await admin.waitForSelector('#dialogue-motif', { timeout: 30000 });

// Motif obligatoire : Confirmer désactivé tant que vide
const confirmer = admin.locator('button[type="submit"]:has-text("Confirmer")').last();
check('confirmer désactivé sans motif', await confirmer.isDisabled());
await admin.fill('#dialogue-motif', 'Suspension de test pour la démo F3.');
await confirmer.click();
await admin.waitForSelector('text=Compte suspendu', { timeout: 120000 });
check('compte suspendu avec motif', true);

// ---------- La connexion du compte suspendu est refusée ----------
const ctxV = await browser.newContext({ viewport: { width: 1440, height: 900 } });
const vise = await ctxV.newPage();
await vise.goto(BASE + '/connexion');
await vise.fill('input[name="identifiant"]', 'acheteur2@terrovia.tg');
await vise.fill('input[name="mot_de_passe"]', 'Acheteur2026!');
await vise.click('button[type="submit"]');
await vise.waitForTimeout(8000);
const urlApresLogin = vise.url();
const corpsLogin = await vise.evaluate(() => document.body.innerText);
check('connexion du compte suspendu refusée', urlApresLogin.includes('/connexion') && /incorrect|suspendu/i.test(corpsLogin), urlApresLogin);
await ctxV.close();

// ---------- Réactivation avec motif ----------
await admin.goto(BASE + '/admin/utilisateurs?statut=suspendu', { waitUntil: 'networkidle' });
await admin.waitForTimeout(4000);
const reactiverBtn = admin.locator('button:has-text("Réactiver")').first();
check('bouton réactiver présent', await reactiverBtn.count() > 0);
await reactiverBtn.click();
await admin.waitForSelector('#dialogue-motif', { timeout: 30000 });
await admin.fill('#dialogue-motif', 'Réactivation après vérification.');
await admin.locator('button[type="submit"]:has-text("Confirmer")').last().click();
await admin.waitForSelector('text=Compte réactivé', { timeout: 120000 });
check('compte réactivé', true);

// ---------- Journal visible à l'écran ----------
await admin.goto(BASE + '/admin/journal', { waitUntil: 'networkidle' });
await admin.waitForTimeout(4000);
const journal = await admin.evaluate(() => document.body.innerText);
check('journal contient suspendre_utilisateur', journal.includes('suspendre_utilisateur'));
check('journal contient reactiver_utilisateur', journal.includes('reactiver_utilisateur'));
check('journal contient le motif', journal.includes('Suspension de test'));

await ctx.close();
await browser.close();

const ko = results.filter(([, ok]) => !ok);
console.log(`\n=== ${results.length - ko.length}/${results.length} PASS ===`);
process.exit(ko.length ? 1 : 0);
