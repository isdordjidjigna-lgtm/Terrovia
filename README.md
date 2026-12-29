# Terrovia API

API REST de **Terrovia**, plateforme togolaise de mise en relation entre producteurs
agricoles et acheteurs. Version 1 : annonces, besoins d'achat, commandes sans
paiement en ligne, et modÃ©ration de base.

## Stack

- **Laravel 13** (PHP 8.3) â€” mode API, pas de front
- **MySQL 8** (base `terrovia`)
- **Laravel Sanctum** (installÃ©, utilisÃ© Ã  partir de l'Ã©tape S1)
- PHPUnit pour les tests

## PrÃ©requis

- PHP 8.3+
- Composer
- MySQL 8 (ou MariaDB 10.4+)
- Base de donnÃ©es `terrovia` crÃ©Ã©e :

```sql
CREATE DATABASE terrovia CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

## Installation

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
php artisan serve
```

L'API est alors disponible sur `http://localhost:8000`.

VÃ©rification rapide : `GET /api/ping` rÃ©pond `{"statut":"ok"}`.

## Configuration (.env)

| Variable | Valeur |
|---|---|
| `DB_CONNECTION` | `mysql` |
| `DB_DATABASE` | `terrovia` |
| `DB_USERNAME` / `DB_PASSWORD` | identifiants MySQL locaux |
| `APP_LOCALE` | `fr` |
| `APP_TIMEZONE` | `Africa/Lome` |

Aucun secret n'est versionnÃ© : tout passe par `.env` (voir `.env.example`).

## Comptes de test

| RÃ´le | Email | Mot de passe |
|---|---|---|
| Administrateur | `admin@terrovia.tg` | `Admin2026!` |
| Producteur (KpalimÃ©) | `producteur1@terrovia.tg` | `Producteur2026!` |
| Producteur (Dapaong) | `producteur2@terrovia.tg` | `Producteur2026!` |
| Acheteur restaurant | `acheteur1@terrovia.tg` | `Acheteur2026!` |
| Acheteur particulier | `acheteur2@terrovia.tg` | `Acheteur2026!` |

Le seed crÃ©e aussi 7 catÃ©gories et 6 annonces (igname, manioc, maÃ¯s,
tomate, piment, huile de palme).

## Tests

```bash
php artisan test
```

Les tests tournent sur SQLite en mÃ©moire (`phpunit.xml`).

## Structure

- `app/Models/` : 12 modÃ¨les Eloquent (`Utilisateur`, `ProfilProducteur`,
  `Categorie`, `Annonce`, `Besoin`, `Proposition`, `Commande`,
  `HistoriqueCommande`, `Avis`, `Signalement`, `JournalAction`, `Notification`)
- `database/migrations/` : 12 tables conforme au script SQL
- `database/seeders/` : catÃ©gories, utilisateurs, annonces
- `routes/api.php` : routes API (actuellement `/api/ping` uniquement â€”
  l'authentification et les routes mÃ©tier arrivent Ã  l'Ã©tape S1)

## API â€” Ã‰tape S1 : comptes, rÃ´les et authentification

Authentification par **jetons Sanctum** (`Authorization: Bearer <jeton>`).

| MÃ©thode | Route | AccÃ¨s | Description |
|---|---|---|---|
| POST | `/api/inscription` | public (6/min) | CrÃ©e un compte `producteur` ou `acheteur` (jamais `admin`) ; crÃ©e `profil_producteur` si producteur |
| POST | `/api/connexion` | public (6/min) | Identifiant = tÃ©lÃ©phone **ou** e-mail + mot de passe ; renvoie le jeton ; 403 si compte suspendu |
| POST | `/api/deconnexion` | connectÃ© | RÃ©voque le jeton courant |
| GET | `/api/moi` | connectÃ© | Profil de l'utilisateur connectÃ© |
| PUT | `/api/moi` | connectÃ© | Mise Ã  jour du profil (champs `profil.*` rÃ©servÃ©s aux producteurs ; rÃ´le/statut non modifiables) |
| GET | `/api/producteur/ping` | rÃ´le `producteur` | Route de test |
| GET | `/api/acheteur/ping` | rÃ´le `acheteur` | Route de test |
| GET | `/api/admin/ping` | rÃ´le `admin` | Route de test |
| GET | `/api/admin/utilisateurs` | rÃ´le `admin` | Liste paginÃ©e (filtres `q`, `role`, `statut`) |
| PATCH | `/api/admin/utilisateurs/{id}/suspendre` | rÃ´le `admin` | Suspension â€” `motif` obligatoire, tracÃ© dans `journal_action` |
| PATCH | `/api/admin/utilisateurs/{id}/reactiver` | rÃ´le `admin` | RÃ©activation â€” `motif` obligatoire, tracÃ© dans `journal_action` |
| GET | `/api/ping` | public | VÃ©rification (S0) |

### Erreurs JSON homogÃ¨nes

Toutes les erreurs `/api` rÃ©pondent en JSON : `401` non authentifiÃ©,
`403` interdit (dont rÃ´le insuffisant et compte suspendu), `404`, `405`,
`422` erreurs de validation par champ, `429` limitation de dÃ©bit.
Messages en franÃ§ais (`lang/fr`).

### Collection Postman

- `postman/Terrovia.postman_collection.json` : une requÃªte par route.
- `postman/local.postman_environment.json` : variables `base_url`,
  `token_acheteur`, `token_producteur`, `token_admin`, `utilisateur_id`.

La requÃªte **Connexion** enregistre automatiquement le jeton dans la variable
correspondante au rÃ´le du compte connectÃ©.

## API â€” Ã‰tape S2 : annonces et catalogue

### Producteur (`role:producteur`)

| MÃ©thode | Route | Description |
|---|---|---|
| POST | `/api/annonces` | Publier une annonce (`titre`, `description`, `categorie_id`, `quantite`, `unite`, `prix`, `localite`, `region`, `date_disponibilite`, `quantite_minimale` facultatif) |
| GET | `/api/mes-annonces` | Ses annonces, tous statuts, paginÃ© |
| PUT | `/api/annonces/{id}` | Modifier â€” propriÃ©taire seul (RG05) |
| PATCH | `/api/annonces/{id}/quantite` | Ajuster le stock (jamais nÃ©gatif ; 0 â†’ `epuisee`) |
| DELETE | `/api/annonces/{id}` | Retrait logique (`retiree`), jamais d'effacement physique |
| POST | `/api/annonces/{id}/photo` | Image jpg/png â‰¤ 2 Mo, nom gÃ©nÃ©rÃ© |

### Public (sans jeton)

| MÃ©thode | Route | Description |
|---|---|---|
| GET | `/api/categories` | Liste des catÃ©gories |
| GET | `/api/annonces` | Catalogue : annonces actives avec stock > 0 ; filtres `q`, `categorie_id`, `region`, `localite`, `prix_min`, `prix_max`, `quantite_min`, `disponible` ; tri `date_desc`/`prix_asc`/`prix_desc` (inconnu â†’ 422) ; 12/page |
| GET | `/api/annonces/{id}` | DÃ©tail + infos **publiques** du producteur (jamais tÃ©lÃ©phone/email/adresse, RG12) |

### Administrateur â€” modÃ©ration des annonces

| MÃ©thode | Route | Description |
|---|---|---|
| GET | `/api/admin/annonces` | Toutes les annonces, tous statuts, filtrables |
| PATCH | `/api/admin/annonces/{id}/masquer` | `motif` obligatoire, journalisÃ© |
| PATCH | `/api/admin/annonces/{id}/afficher` | RÃ©affiche une annonce masquÃ©e, journalisÃ© |
| DELETE | `/api/admin/annonces/{id}` | Retrait logique, `motif` obligatoire, journalisÃ© |

Le seed contient **12 annonces** (3 rÃ©gions, toutes catÃ©gories, une Ã©puisÃ©e).

### Commandes (S3)

| MÃ©thode | Route | RÃ´le | Description |
|---|---|---|---|
| POST | `/api/commandes` | acheteur | Demande de commande (`annonce_id`, `quantite`) â†’ `en_attente` |
| GET | `/api/acheteur/commandes` | acheteur | Ses commandes, filtre `?statut=` |
| GET | `/api/producteur/commandes` | producteur | Commandes sur ses annonces |
| GET | `/api/commandes/{id}` | parties + admin | DÃ©tail + historique ; coordonnÃ©es de l'autre partie seulement si `acceptee`/`terminee` (EF-28) |
| PATCH | `/api/commandes/{id}/accepter` | producteur | Transaction + `lockForUpdate` : stock dÃ©duit, `prix_convenu` figÃ©, `epuisee` si 0 ; 409 si stock insuffisant |
| PATCH | `/api/commandes/{id}/refuser` | producteur | `motif` obligatoire |
| PATCH | `/api/commandes/{id}/annuler` | acheteur ou producteur | `motif` obligatoire ; restitue le stock si `acceptee` |
| PATCH | `/api/commandes/{id}/confirmer-reception` | acheteur | `acceptee` â†’ `terminee` |
| GET | `/api/admin/commandes` | admin | Lecture seule, filtres `statut`, `region`, `reference` |

Transitions (RG08) : `en_attente â†’ acceptee|refusee|annulee`, `acceptee â†’ terminee|annulee`. Chaque changement Ã©crit `historique_commande` et notifie l'autre partie.

### Besoins d'achat et propositions (S4)

| MÃ©thode | Route | RÃ´le | Description |
|---|---|---|---|
| POST | `/api/besoins` | acheteur | Publier un besoin (`produit`, `categorie_id`, `quantite`, `unite`, `lieu_livraison`, `date_expiration` future, `budget_indicatif` facultatif) |
| GET | `/api/acheteur/besoins` | acheteur | Ses besoins, `?statut=`, avec `propositions_count` |
| PATCH | `/api/besoins/{id}/annuler` | acheteur | `motif` obligatoire, besoin encore ouvert |
| GET | `/api/besoins/{id}/propositions` | acheteur | Propositions reÃ§ues sur son besoin |
| PATCH | `/api/propositions/{id}/retenir` | acheteur | Transaction : proposition retenue, autres refusÃ©es, besoin `pourvu`, **commande `en_attente` crÃ©Ã©e** |
| GET | `/api/besoins` | producteur | Besoins ouverts non expirÃ©s ; filtres `q`, `categorie_id`, `region`, `quantite_min` ; tri par date limite |
| GET | `/api/besoins/{id}` | producteur | DÃ©tail (404 si clos/expirÃ©) |
| POST | `/api/besoins/{id}/propositions` | producteur | `annonce_id` (la sienne, active), `quantite` â‰¤ stock, `prix_unitaire`, `message` ; 1 proposition/besoin (409) |
| GET | `/api/producteur/propositions` | producteur | Ses propositions et statuts |
| PATCH | `/api/propositions/{id}/retirer` | producteur | Retire une proposition `en_attente` |
| GET | `/api/admin/besoins` | admin | Lecture seule, filtres |

**Expiration** : `php artisan besoins:expirer` passe en `expire` les besoins dont `date_expiration` est dÃ©passÃ©e (propositions en attente â†’ `non_retenue`, notification Ã  l'acheteur). PlanifiÃ© chaque heure : `php artisan schedule:work` en local, `schedule:run` via cron en production. Un besoin Ã©chu est aussi traitÃ© comme expirÃ© Ã  la lecture.

### Avis, signalements, confiance et indicateurs (S5)

| MÃ©thode | Route | RÃ´le | Description |
|---|---|---|---|
| POST | `/api/commandes/{id}/avis` | parties Ã  la commande | `note` 1-5, `commentaire` facultatif ; commande `terminee` requise ; 1 avis/auteur (409) |
| GET | `/api/producteurs/{id}/avis` | public | Avis non masquÃ©s, `note_moyenne`, `nombre_avis` |
| PATCH | `/api/admin/avis/{id}/masquer` `/afficher` | admin | `motif` obligatoire, journalisÃ© ; aucune modification de contenu (EF-35) |
| POST | `/api/signalements` | tout utilisateur | `annonce_id` **ou** `compte_vise_id` (jamais les deux), `motif`, `description` ; pas d'auto-signalement, pas de doublon ouvert |
| GET | `/api/mes-signalements` | utilisateur | Ses signalements, `?statut=` |
| GET | `/api/admin/signalements` | admin | Tous les signalements, `?statut=` |
| PATCH | `/api/admin/signalements/{id}` | admin | `statut` = `en_cours`/`traite`/`rejete` ; `decision_motif` obligatoire pour `traite`/`rejete` ; journalisÃ© + notification Ã  l'auteur |
| GET | `/api/admin/journal` | admin | Journal d'actions : filtres `action`, `admin_id`, `date_debut`/`date_fin` ; lecture seule |
| GET | `/api/admin/indicateurs` | admin | Comptes par rÃ´le/statut, annonces actives, besoins ouverts, commandes par statut, signalements en attente, avis masquÃ©s |
| GET | `/api/producteur/statistiques` | producteur | Annonces actives, commandes par statut, note moyenne, dÃ©lai moyen de rÃ©ponse (heures) |
| GET | `/api/notifications` | utilisateur | Les siennes, non lues d'abord |
| PATCH | `/api/notifications/{id}/lue` | destinataire | Marquer lue |
| PATCH | `/api/notifications/tout-lire` | utilisateur | Tout marquer lu |

## Ã‰tapes

- **S0** : mise en place â€” schÃ©ma, modÃ¨les, seeders, `/api/ping`
- **S1** : comptes, rÃ´les et authentification Sanctum
- **S2** : annonces, catalogue public, modÃ©ration
- **S3** : commandes et gestion du stock
- **S4** : besoins d'achat et propositions
- **S5 (cette branche)** : avis, signalements, journal, notifications, indicateurs


## Sécurité et démonstration (S6)

- Durcissement : voir `docs/SECURITE.md` et `docs/API.md`.
- Jeu de données jury : `php artisan db:seed --class=DemoSeeder` (comptes `@demo.tg`, mot de passe `Demo2026!`).
- Rejouer la collection : `npx newman run postman/Terrovia.postman_collection.json -e postman/local.postman_environment.json` (ou import dans Postman).
- Rate limiting : 6/min sur connexion/inscription, 60/min global par utilisateur/IP.
- CORS : définir `FRONTEND_URL` dans `.env`.

## Front web (F1 + F2)

- Pages Blade + Tailwind 4 (Vite) + Alpine.js : voir ``docs/FRONT.md``.
- ``npm install && npm run dev`` (ou ``npm run build``) + ``php artisan serve``.
- Auth front = session Laravel + Sanctum stateful ; aucun jeton côté client.
- Captures : ``docs/captures/``.
- F1 : pages publiques (accueil, catalogue, annonce, producteur, auth, profil, erreurs).
- F2 : espaces acheteur et producteur (tableaux de bord, commandes, besoins,
  annonces, propositions, notifications) — protégés par rôle, 403 HTML.
- Tests : ``php artisan test`` (FrontTest + FrontEspaceTest).
- Parcours E2E : ``node parcours-f2.mjs`` (Edge/Playwright, 12 étapes PASS).
- Captures F2 : ``captures-f2.mjs``.
