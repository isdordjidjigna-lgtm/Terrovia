# Front web Terrovia (F1)

## Choix d'authentification

**Session Laravel (garde `web`) + Sanctum en mode Â« stateful Â» pour `/api/*`.**

- Le front et l'API sont sur le **mÃªme domaine** : un cookie de session `httpOnly`
  + `SameSite=Lax` suffit, avec le CSRF standard des routes `web`.
- `EnsureFrontendRequestsAreStateful` est ajoutÃ© en tÃªte du groupe `api` : les
  requÃªtes `fetch()` same-origin (cookie + `X-XSRF-TOKEN`) sont authentifiÃ©es par
  la session via le garde Sanctum. Les requÃªtes avec `Authorization: Bearer`
  (Postman, tests, mobile futur) **ne passent pas** par ce middleware et restent
  inchangÃ©es â€” les 145 tests API existants sont prÃ©servÃ©s.
- **Aucun jeton n'est jamais stockÃ©** dans le navigateur (ni localStorage ni
  sessionStorage). `window.api()` envoie `credentials: 'same-origin'` et lit le
  jeton CSRF depuis le cookie `XSRF-TOKEN`.
- Login web : `POST /connexion` â†’ `Auth::login()` + `session()->regenerate()`.
  Message d'erreur volontairement gÃ©nÃ©rique (Â« Identifiants incorrects. Â»).
- `SANCTUM_STATEFUL_DOMAINS` dans `.env` doit contenir l'origine du front
  (`localhost:8000` par dÃ©faut).

## Structure des vues

```
resources/views/
â”œâ”€â”€ layouts/app.blade.php        # header, nav (rÃ´le), footer, @vite, @stack
â”œâ”€â”€ components/
â”‚   â”œâ”€â”€ bouton.blade.php         # variantes primaire/secondaire/danger
â”‚   â”œâ”€â”€ champ.blade.php          # label + input + erreur par champ
â”‚   â”œâ”€â”€ alerte.blade.php         # info/succes/erreur
â”‚   â”œâ”€â”€ badge.blade.php          # statuts mÃ©tier franÃ§ais
â”‚   â”œâ”€â”€ carte-annonce.blade.php  # carte produit (rendu serveur)
â”‚   â””â”€â”€ pagination.blade.php     # paginator Laravel
â”œâ”€â”€ pages/                       # accueil, catalogue, annonce, producteur,
â”‚                                # connexion, inscription, profil
â””â”€â”€ errors/                      # 403, 404, 419, 500 + erreur.blade.php
```

- Les pages dynamiques (catalogue, profil) chargent les donnÃ©es via `fetch()`
  vers `/api/*` + Alpine.js ; tout est rendu avec `x-text` (Ã©chappÃ©).
  Les pages d'accueil, dÃ©tail et profil producteur sont rendues cÃ´tÃ© serveur
  avec `{{ }}` (Ã©chappÃ© Blade).
- **Jamais de `{!! !!}`** sur du contenu utilisateur.
- Police : pile systÃ¨me (dÃ©faut Vite Â« Instrument Sans Â» auto-hÃ©bergÃ©e).
  CSS compilÃ© par Tailwind 4 (`@theme` dans `resources/css/app.css`).

## Palette (extraite des maquettes)

| Token | Valeur | Usage |
|---|---|---|
| `encre` | `#181818` | fonds sombres, texte principal |
| `foret` | `#206040` | primaire, liens, badges valides |
| `foret-fonce` | `#103828` | hover, texte sur fond clair |
| `foret-doux` | `#e8f0e8` | fonds badges succÃ¨s |
| `creme` | `#f8f8f0` | fond de page clair |
| `sable` | `#f0d8b0` | accents chauds |
| `paille` | `#f8f0c8` | accents, survol nav sombre |
| `terre` | `#705030` | erreurs, accents chauds |
| `gris` / `brume` | `#585858` / `#909090` | textes secondaires |

## Lancer le front

```bash
npm install
npm run dev      # Vite HMR (http://localhost:5173)
npm run build    # build de production â†’ public/build
php artisan serve  # http://localhost:8000
```

Pour la dÃ©mo : `php artisan db:seed --class=DemoSeeder` puis comptes `@demo.tg` / `Demo2026!`.

## Captures d'Ã©cran

`docs/captures/` â€” pages principales Ã  1440 / 834 / 390 px.

## Régénérer les captures

```bash
php artisan serve &
node captures.mjs   # nécessite playwright (devDependency) + Edge/Chrome
```


## F2 — Espaces acheteur et producteur

### Protection des pages

- Routes `web` groupées par rôle : `role.web:acheteur` / `role.web:producteur`
  (`App\Http\Middleware\RestreindreRoleWeb`) → page 403 HTML aux couleurs du site
  au lieu du JSON 403 de l'API. Un visiteur est redirigé vers `/connexion`
  (middleware `auth`, `redirectGuestsTo`).
- `/commandes/{id}` et `/notifications` sont accessibles à tout utilisateur
  connecté ; les autres pages d'espace exigent le bon rôle.
- `PageController::espace()` redirige `/espace` vers le tableau de bord du rôle.

### Pages F2 (coquilles Blade + fetch /api)

| Route | Vue | Données |
|---|---|---|
| `/espace/acheteur` | `pages/espace/acheteur` | `/api/acheteur/commandes`, `/api/acheteur/besoins`, `/api/notifications` |
| `/mes-commandes` | `pages/commandes/index` | `/api/acheteur/commandes` (filtres statut) |
| `/commandes/{id}` | `pages/commandes/show` | `/api/commandes/{id}` + historique, actions, avis |
| `/commande/nouvelle/{annonce}` | `pages/commandes/nouvelle` | POST `/api/commandes` (contrôle min/max côté client + 422 API) |
| `/mes-besoins` | `pages/besoins/index` | `/api/acheteur/besoins`, POST `/api/besoins`, propositions, retenir/retirer, annuler |
| `/besoins/{id}/propositions` | `pages/besoins/propositions` | `/api/besoins/{id}/propositions` (403 si besoin d'un autre) |
| `/espace/producteur` | `pages/espace/producteur` | `/api/producteur/statistiques`, annonces, commandes en attente |
| `/mes-annonces` (+ nouvelle/modifier) | `pages/annonces/*` | `/api/mes-annonces`, POST/PUT `/api/annonces`, quantité, photo, DELETE |
| `/demandes` | `pages/commandes/demandes` | `/api/producteur/commandes` (accepter/refuser/annuler, 409 géré) |
| `/besoins-achat` (+ `{id}`) | `pages/besoins/achat*` | `/api/producteur/besoins`, POST `/api/besoins/{id}/propositions` |
| `/mes-propositions` | `pages/besoins/propositions-producteur` | `/api/producteur/propositions`, retirer |
| `/notifications` | `pages/notifications` | `/api/notifications`, lue, tout-lire |

### Règles respectées

- **Aucune règle métier côté front** : tout passe par `/api/*` (stateful).
- Coordonnées jamais affichées avant `acceptee`/`terminee` : le front ne les
  rend que si `commande.coordonnees_visibles` est vrai (fourni par l'API).
- Étoiles d'avis : `<input type="radio" class="sr-only">` dans un fieldset —
  navigables au clavier (flèches), `aria-label` par note.
- Accessibilité : labels sur chaque champ, `aria-invalid`/`aria-describedby`
  pour les erreurs, boutons désactivés pendant l'envoi (`x-bind:disabled`),
  squelettes de chargement et états vides sur chaque liste.
- `x-show` et classe `hidden` ne se combinent jamais (conflit display) ;
  `x-cloak` gère le pré-boot Alpine.
- `window.api` est défini **avant** `Alpine.start()` dans `app.js` : les
  `init()` des composants peuvent appeler `api()` immédiatement.

### Tests et parcours

- `tests/Feature/FrontEspaceTest.php` : 13 tests (200 par rôle, 403 croisé,
  redirect visiteur, coordonnées absentes avant acceptation, XSS).
- `parcours-f2.mjs` : E2E navigateur (Edge/Playwright) — **12/12 PASS** :
  connexion acheteur → demande (contrôle min) → acceptation producteur →
  coordonnées → confirmation réception → avis 5★.
- `captures-f2.mjs` : captures des pages F2 à 1440/834/390 dans `docs/captures/`.

## F3 — Administration + finition

### Pages admin (toutes sous `role.web:admin`, préfixe `/admin`)

| Route | Vue | API |
|---|---|---|
| `/admin` | `pages/admin/tableau-de-bord` | `GET /api/admin/indicateurs` |
| `/admin/utilisateurs` | `pages/admin/utilisateurs` | `GET /api/admin/utilisateurs`, PATCH `…/suspendre|reactiver` (motif) |
| `/admin/annonces` | `pages/admin/annonces` | `GET /api/admin/annonces`, PATCH masquer/afficher, DELETE (motif) |
| `/admin/annonces/{id}` | `pages/admin/annonce` | `GET /api/admin/annonces/{id}` (ajout F3) |
| `/admin/moderation` | `pages/admin/moderation` | `GET /api/admin/signalements`, PATCH `…/{id}` ; `GET /api/admin/avis` (ajout F3), PATCH masquer/afficher |
| `/admin/commandes` | `pages/admin/commandes` | `GET /api/admin/commandes` (lecture seule) |
| `/admin/commandes/{id}` | `pages/admin/commande` | `GET /api/commandes/{id}` (admin autorisé, historique inclus) |
| `/admin/journal` | `pages/admin/journal` | `GET /api/admin/journal` (filtres action/admin/période) |
| `/admin/stocks` | `pages/admin/stocks` | `GET /api/admin/annonces?per_page=100` (lecture seule) |

### Choix techniques F3

- **Dialogue à motif obligatoire** : composant `x-dialogue-motif` + helper
  `window.motifDialog()` dans `app.js`. L'action reçoit le motif et renvoie
  `true` ou un message d'erreur (affiché dans le dialogue, y compris les 422
  de l'API). Bouton « Confirmer » désactivé tant que le motif est vide.
- **Auto-suspension** : l'API refuse (403) et le front masque le bouton sur sa
  propre ligne (« (vous) »).
- **Stock faible** : pas de quantité initiale en base → seuil =
  `max(quantite_min, 10)` calculé côté client sur la liste complète
  (`per_page=100`, ajouté à l'endpoint admin annonces).
- **Modération** : actions directes sur la cible du signalement (masquer
  l'annonce, suspendre le compte) sans quitter la page.

### Accessibilité — contrastes WCAG AA (palette inchangée)

Calculés sur les couples réellement utilisés :

| Couleurs | Ratio | Verdict |
|---|---|---|
| encre #181818 / creme #f8f8f0 | 16,64 | OK |
| creme / encre (nav, footer) | 16,64 | OK |
| foret #206040 / creme | 7,01 | OK |
| foret-fonce #103828 / creme | 12,16 | OK |
| foret-fonce / foret-doux #e8f0e8 | 11,16 | OK |
| terre #705030 / creme | 6,83 | OK |
| terre / paille #f8f0c8 | 6,35 | OK |
| gris #585858 / creme | 6,67 | OK |
| paille #f8f0c8 / encre | 15,46 | OK |
| foret / foret-doux | 6,43 | OK |
| creme / foret (boutons) | 7,01 | OK |
| **brume #909090 / blanc** | **3,19** | **ÉCHEC AA texte normal** (passe seulement en « grand texte » ≥ 3:1) |

**Échec signalé (couleurs non modifiées, consigne respectée)** : `brume`
sert aux textes tertiaires (dates, indications). Pour un usage en petit
texte, le seuil AA 4,5:1 n'est pas atteint (3,19). Recommandation si le
projet évolue : réserver `brume` aux grands textes ou l'assombrir.

Autres points : `<html lang="fr">`, titres de page par écran
(`@section('titre')`), labels sur tous les champs, `aria-invalid` /
`aria-describedby` sur les erreurs de saisie, dialogue modal avec
`role="dialog"`, `aria-modal`, fermeture Échap, focus visible
(`focus:ring`), parcours clavier complet (Tab/Entrée, radios d'avis
navigables aux flèches).

### Performance

- `npm run build` : CSS 25,9 kB + JS 54 kB (gzip ~24 kB total) — pas de
  framework lourd, Alpine seulement.
- Images : `loading="lazy"`, `object-cover` ; pas de redimensionnement
  serveur (les photos uploadées sont stockées telles quelles — voir écarts).
- Lighthouse mobile : voir `docs/LIGHTHOUSE.md` (chiffres mesurés).

### Réinitialisation démo

```bash
php artisan terrovia:reinitialiser-demo --force   # migrate:fresh + DemoSeeder
```

Refuse de tourner si `APP_ENV=production`.

## Écarts avec les maquettes (F1–F3)

- **Couleurs** : palette extraite par analyse de pixels du PNG Figma ;
  l'affectation des teintes aux éléments (fonds vs accents) est une
  interprétation — à valider visuellement contre les maquettes.
- **Textes** : rédigés en français cohérents avec l'esprit des maquettes,
  pas copiés à l'identique (le PNG géant n'est pas lisible par OCR).
- **Mobile** : les listes utilisent des cartes empilées responsives
  (`grid` + `md:`) plutôt qu'une transformation table→cartes dédiée ;
  à affiner pour coller au pixel près aux maquettes M04/M05/M06.
- **Stocks (admin)** : la « quantité initiale » n'existe pas en base ;
  le filtre « stock faible » utilise `max(quantite_min, 10)` comme seuil
  (documenté dans la page). Aucune modification de stock par l'admin.
- **Photos** : uploadées telles quelles (pas de redimensionnement
  serveur) ; `loading="lazy"` côté affichage.
- **Accessibilité** : un couple de couleurs échoue AA en petit texte
  (`brume` sur blanc, 3,19 — voir tableau des contrastes). Couleurs
  conservées conformément à la consigne.
