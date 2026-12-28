# Front web Terrovia (F1)

## Choix d'authentification

**Session Laravel (garde `web`) + Sanctum en mode « stateful » pour `/api/*`.**

- Le front et l'API sont sur le **même domaine** : un cookie de session `httpOnly`
  + `SameSite=Lax` suffit, avec le CSRF standard des routes `web`.
- `EnsureFrontendRequestsAreStateful` est ajouté en tête du groupe `api` : les
  requêtes `fetch()` same-origin (cookie + `X-XSRF-TOKEN`) sont authentifiées par
  la session via le garde Sanctum. Les requêtes avec `Authorization: Bearer`
  (Postman, tests, mobile futur) **ne passent pas** par ce middleware et restent
  inchangées — les 145 tests API existants sont préservés.
- **Aucun jeton n'est jamais stocké** dans le navigateur (ni localStorage ni
  sessionStorage). `window.api()` envoie `credentials: 'same-origin'` et lit le
  jeton CSRF depuis le cookie `XSRF-TOKEN`.
- Login web : `POST /connexion` → `Auth::login()` + `session()->regenerate()`.
  Message d'erreur volontairement générique (« Identifiants incorrects. »).
- `SANCTUM_STATEFUL_DOMAINS` dans `.env` doit contenir l'origine du front
  (`localhost:8000` par défaut).

## Structure des vues

```
resources/views/
├── layouts/app.blade.php        # header, nav (rôle), footer, @vite, @stack
├── components/
│   ├── bouton.blade.php         # variantes primaire/secondaire/danger
│   ├── champ.blade.php          # label + input + erreur par champ
│   ├── alerte.blade.php         # info/succes/erreur
│   ├── badge.blade.php          # statuts métier français
│   ├── carte-annonce.blade.php  # carte produit (rendu serveur)
│   └── pagination.blade.php     # paginator Laravel
├── pages/                       # accueil, catalogue, annonce, producteur,
│                                # connexion, inscription, profil
└── errors/                      # 403, 404, 419, 500 + erreur.blade.php
```

- Les pages dynamiques (catalogue, profil) chargent les données via `fetch()`
  vers `/api/*` + Alpine.js ; tout est rendu avec `x-text` (échappé).
  Les pages d'accueil, détail et profil producteur sont rendues côté serveur
  avec `{{ }}` (échappé Blade).
- **Jamais de `{!! !!}`** sur du contenu utilisateur.
- Police : pile système (défaut Vite « Instrument Sans » auto-hébergée).
  CSS compilé par Tailwind 4 (`@theme` dans `resources/css/app.css`).

## Palette (extraite des maquettes)

| Token | Valeur | Usage |
|---|---|---|
| `encre` | `#181818` | fonds sombres, texte principal |
| `foret` | `#206040` | primaire, liens, badges valides |
| `foret-fonce` | `#103828` | hover, texte sur fond clair |
| `foret-doux` | `#e8f0e8` | fonds badges succès |
| `creme` | `#f8f8f0` | fond de page clair |
| `sable` | `#f0d8b0` | accents chauds |
| `paille` | `#f8f0c8` | accents, survol nav sombre |
| `terre` | `#705030` | erreurs, accents chauds |
| `gris` / `brume` | `#585858` / `#909090` | textes secondaires |

## Lancer le front

```bash
npm install
npm run dev      # Vite HMR (http://localhost:5173)
npm run build    # build de production → public/build
php artisan serve  # http://localhost:8000
```

Pour la démo : `php artisan db:seed --class=DemoSeeder` puis comptes `@demo.tg` / `Demo2026!`.

## Captures d'écran

`docs/captures/` — pages principales à 1440 / 834 / 390 px.

## R�g�n�rer les captures

```bash
php artisan serve &
node captures.mjs   # n�cessite playwright (devDependency) + Edge/Chrome
```
