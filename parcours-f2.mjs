// Parcours F2 de bout en bout (navigateur Edge via Playwright) :
// acheteur commande → producteur accepte → acheteur voit coordonnées + confirme
// la réception → laisse un avis. Chaque étape affiche PASS/FAIL.
import { chromium } from 'playwright';

const BASE = 'http://localhost:8000';
const results = [];
const check = (nom, ok, detail = '') => {
    results.push([nom, ok]);
    console.log(`${ok ? 'PASS' : 'FAIL'} ${nom}${detail ? ' — ' + detail : ''}`);
};

async function login(page, identifiant, mdp, attendu) {
    await page.goto(BASE + '/connexion');
    await page.fill('input[name="identifiant"]', identifiant);
    await page.fill('input[name="mot_de_passe"]', mdp);
    await page.click('button[type="submit"]');
    await page.waitForURL('**' + attendu, { timeout: 90000 });
}

const browser = await chromium.launch({ channel: 'msedge' });

// ---------- ACHETEUR : demande de commande ----------
const ctxA = await browser.newContext({ viewport: { width: 1440, height: 900 } });
const acheteur = await ctxA.newPage();
acheteur.on('response', r => { if (r.url().includes('/api/')) console.log('[api-A]', r.status(), r.url()); });
acheteur.on('pageerror', e => console.log('[pageerror-A]', e.message.slice(0, 200)));
await login(acheteur, 'acheteur1@terrovia.tg', 'Acheteur2026!', '/profil');
check('connexion acheteur', true);

await acheteur.goto(BASE + '/annonces/1', { waitUntil: 'networkidle' });
await acheteur.click('text=Demander une commande');
await acheteur.waitForURL('**/commande/nouvelle/1');
check('page demande de commande', true);

// Quantité sous le minimum → erreur lisible, pas d'envoi
const submitBtn = 'form:has(#quantite) button[type="submit"]';
await acheteur.fill('#quantite', '10');
await acheteur.click(submitBtn);
await acheteur.waitForSelector('#erreur-quantite:not([style*="display: none"])', { timeout: 5000 }).catch(() => {});
const errMin = await acheteur.textContent('#erreur-quantite').catch(() => '');
check('quantité < min rejetée côté client', /minimum/i.test(errMin || ''), errMin.trim());

// Quantité valide : 60 kg (min 50, stock 500)
await acheteur.fill('#quantite', '60');
await acheteur.click(submitBtn);
await acheteur.waitForSelector('text=Demande envoyée', { timeout: 90000 });
check('demande de commande envoyée', true);

// Récupère l'id de la commande via l'API stateful
const commande = await acheteur.evaluate(async () => {
    const r = await fetch('/api/acheteur/commandes?statut=en_attente');
    const d = await r.json();
    return d.data?.[0];
});
check('commande créée (en_attente)', !!commande, commande?.reference);
const commandeId = commande.id;

// Coordonnées masquées avant acceptation
await acheteur.goto(BASE + '/commandes/' + commandeId, { waitUntil: 'networkidle' });
await acheteur.waitForFunction(
    () => document.body.innerText.includes('seront visibles') || document.body.innerText.includes('Coordonnées'),
    { timeout: 90000 });
const texteAvant = await acheteur.evaluate(() => document.body.innerText);
check('coordonnées masquées avant acceptation', texteAvant.includes('seront visibles une fois la commande acceptée') && !texteAvant.includes('Coordonnées'));

// ---------- PRODUCTEUR : accepte ----------
const ctxP = await browser.newContext({ viewport: { width: 1440, height: 900 } });
const producteur = await ctxP.newPage();
producteur.on('response', r => { if (r.url().includes('/api/')) console.log('[api-P]', r.status(), r.url()); });
producteur.on('pageerror', e => console.log('[pageerror-P]', e.message.slice(0, 200)));
await login(producteur, 'producteur1@terrovia.tg', 'Producteur2026!', '/profil');
check('connexion producteur', true);

await producteur.goto(BASE + '/commandes/' + commandeId, { waitUntil: 'networkidle' });
await producteur.waitForSelector('text=Accepter la commande', { timeout: 90000 });
await producteur.click('text=Accepter la commande');
await producteur.waitForSelector('text=Commande acceptée', { timeout: 90000 });
check('producteur accepte la commande', true);

// ---------- ACHETEUR : coordonnées + réception + avis ----------
await acheteur.goto(BASE + '/commandes/' + commandeId, { waitUntil: 'networkidle' });
await acheteur.waitForFunction(
    () => document.body.innerText.includes('Coordonnées') && !document.body.innerText.includes('seront visibles'),
    { timeout: 90000 });
const texteApres = await acheteur.evaluate(() => document.body.innerText);
check('coordonnées visibles après acceptation', texteApres.includes('Coordonnées') && !texteApres.includes('seront visibles'));

await acheteur.click('text=Confirmer la réception');
await acheteur.waitForSelector('text=Réception confirmée', { timeout: 90000 });
check('réception confirmée', true);

// Avis : note 5 étoiles + commentaire
await acheteur.waitForSelector('text=Laisser un avis', { timeout: 90000 });
const sectionAvis = acheteur.locator('text=Laisser un avis');
check('formulaire avis visible (commande terminée)', await sectionAvis.count() > 0);
await acheteur.locator('input[name="note"][value="5"]').evaluate(el => el.click());
await acheteur.fill('#commentaire', 'Produit frais et livraison rapide.');
await acheteur.click('text=Envoyer l\'avis');
await acheteur.waitForSelector('text=avis a été enregistré', { timeout: 90000 });
check('avis envoyé', true);

await ctxA.close();
await ctxP.close();
await browser.close();

const ko = results.filter(([, ok]) => !ok);
console.log(`\n=== ${results.length - ko.length}/${results.length} PASS ===`);
process.exit(ko.length ? 1 : 0);
