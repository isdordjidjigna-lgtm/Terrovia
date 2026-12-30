# Terrovia API

API REST de **Terrovia**, plateforme togolaise de mise en relation entre producteurs
agricoles et acheteurs. Version 1 : annonces, besoins d'achat, commandes sans
paiement en ligne, et modération de base.

## Stack

- **Laravel 13** (PHP 8.3) — mode API, pas de front
- **MySQL 8** (base `terrovia`)
- **Laravel Sanctum** (installé, utilisé à partir de l'étape S1)
- PHPUnit pour les tests

## Prérequis

- PHP 8.3+
- Composer
- MySQL 8 (ou MariaDB 10.4+)
- Base de données `terrovia` créée :

```sql
CREATE DATABASE terrovia CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

## Installation complète (≈ 10 min)

### 1. Prérequis

- PHP 8.3+ (extensions : pdo_mysql, mbstring, openssl, tokenizer, xml, ctype, json, bcmath)
- Composer 2
- Node.js 20+ (pour le front : Tailwind 4 + Alpine.js via Vite)
- MySQL 8 ou MariaDB 10.4+

### 2. Backend

```bash
git clone https://github.com/isdordjidjigna-lgtm/Terrovia.git
cd Terrovia
composer install
cp .env.example .env
php artisan key:generate
```

Créer la base et renseigner `.env` (`DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`) :

```sql
CREATE DATABASE terrovia CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

```bash
php artisan migrate:fresh --seed     # jeu de test : admin/producteurs/acheteurs
npm install
npm run build                        # assets front compilés (requis hors dev)
php artisan serve                    # http://localhost:8000
```

Le site est alors accessible sur `http://localhost:8000` (front Blade + API `/api`).

### 3. Jeu de données de démonstration (soutenance)

```bash
php artisan db:seed --class=DemoSeeder
# ou remise à zéro complète :
php artisan terrovia:reinitialiser-demo --force
```

Comptes démo : voir « Comptes de test » ci-dessous (mot de passe `Demo2026!`
pour `DemoSeeder`, `Admin2026!`/`Producteur2026!`/`Acheteur2026!` pour les seeders de base).

### 4. Tâches planifiées (scheduler)

Une commande planifiée expire les besoins dont la date limite est dépassée
(`besoins:expirer`, horaire — voir `routes/console.php`). En production :

```bash
* * * * * cd /chemin/vers/Terrovia && php artisan schedule:run >> /dev/null 2>&1
```

En développement : `php artisan schedule:work`.

### 5. Tests

```bash
php artisan test        # 181 tests feature (SQLite en mémoire)
npm run build           # compile les assets
node parcours-f2.mjs    # parcours E2E acheteur→producteur (Edge/Playwright)
node parcours-admin.mjs # parcours E2E admin (suspendre/réactiver/journal)
```
## Configuration (.env)

| Variable | Valeur |
|---|---|
| `DB_CONNECTION` | `mysql` |
| `DB_DATABASE` | `terrovia` |
| `DB_USERNAME` / `DB_PASSWORD` | identifiants MySQL locaux |
| `APP_LOCALE` | `fr` |
| `APP_TIMEZONE` | `Africa/Lome` |

Aucun secret n'est versionné : tout passe par `.env` (voir `.env.example`).

## Comptes de test

| Rôle | Email | Mot de passe |
|---|---|---|
| Administrateur | `admin@terrovia.tg` | `Admin2026!` |
| Producteur (Kpalimé) | `producteur1@terrovia.tg` | `Producteur2026!` |
| Producteur (Dapaong) | `producteur2@terrovia.tg` | `Producteur2026!` |
| Acheteur restaurant | `acheteur1@terrovia.tg` | `Acheteur2026!` |
| Acheteur particulier | `acheteur2@terrovia.tg` | `Acheteur2026!` |

Le seed crée aussi 7 catégories et 6 annonces (igname, manioc, maïs,
tomate, piment, huile de palme).

## Tests

```bash
php artisan test
```

Les tests tournent sur SQLite en mémoire (`phpunit.xml`).

## Structure

- `app/Models/` : 12 modèles Eloquent (`Utilisateur`, `ProfilProducteur`,
  `Categorie`, `Annonce`, `Besoin`, `Proposition`, `Commande`,
  `HistoriqueCommande`, `Avis`, `Signalement`, `JournalAction`, `Notification`)
- `database/migrations/` : 12 tables conforme au script SQL
- `database/seeders/` : catégories, utilisateurs, annonces
- `routes/api.php` : routes API (actuellement `/api/ping` uniquement —
  l'authentification et les routes métier arrivent à l'étape S1)

## API — Étape S1 : comptes, rôles et authentification

Authentification par **jetons Sanctum** (`Authorization: Bearer <jeton>`).

| Méthode | Route | Accès | Description |
|---|---|---|---|
| POST | `/api/inscription` | public (6/min) | Crée un compte `producteur` ou `acheteur` (jamais `admin`) ; crée `profil_producteur` si producteur |
| POST | `/api/connexion` | public (6/min) | Identifiant = téléphone **ou** e-mail + mot de passe ; renvoie le jeton ; 403 si compte suspendu |
| POST | `/api/deconnexion` | connecté | Révoque le jeton courant |
| GET | `/api/moi` | connecté | Profil de l'utilisateur connecté |
| PUT | `/api/moi` | connecté | Mise à jour du profil (champs `profil.*` réservés aux producteurs ; rôle/statut non modifiables) |
| GET | `/api/producteur/ping` | rôle `producteur` | Route de test |
| GET | `/api/acheteur/ping` | rôle `acheteur` | Route de test |
| GET | `/api/admin/ping` | rôle `admin` | Route de test |
| GET | `/api/admin/utilisateurs` | rôle `admin` | Liste paginée (filtres `q`, `role`, `statut`) |
| PATCH | `/api/admin/utilisateurs/{id}/suspendre` | rôle `admin` | Suspension — `motif` obligatoire, tracé dans `journal_action` |
| PATCH | `/api/admin/utilisateurs/{id}/reactiver` | rôle `admin` | Réactivation — `motif` obligatoire, tracé dans `journal_action` |
| GET | `/api/ping` | public | Vérification (S0) |

### Erreurs JSON homogènes

Toutes les erreurs `/api` répondent en JSON : `401` non authentifié,
`403` interdit (dont rôle insuffisant et compte suspendu), `404`, `405`,
`422` erreurs de validation par champ, `429` limitation de débit.
Messages en français (`lang/fr`).

### Collection Postman

- `postman/Terrovia.postman_collection.json` : une requête par route.
- `postman/local.postman_environment.json` : variables `base_url`,
  `token_acheteur`, `token_producteur`, `token_admin`, `utilisateur_id`.

La requête **Connexion** enregistre automatiquement le jeton dans la variable
correspondante au rôle du compte connecté.

## API — Étape S2 : annonces et catalogue

### Producteur (`role:producteur`)

| Méthode | Route | Description |
|---|---|---|
| POST | `/api/annonces` | Publier une annonce (`titre`, `description`, `categorie_id`, `quantite`, `unite`, `prix`, `localite`, `region`, `date_disponibilite`, `quantite_minimale` facultatif) |
| GET | `/api/mes-annonces` | Ses annonces, tous statuts, paginé |
| PUT | `/api/annonces/{id}` | Modifier — propriétaire seul (RG05) |
| PATCH | `/api/annonces/{id}/quantite` | Ajuster le stock (jamais négatif ; 0 → `epuisee`) |
| DELETE | `/api/annonces/{id}` | Retrait logique (`retiree`), jamais d'effacement physique |
| POST | `/api/annonces/{id}/photo` | Image jpg/png ≤ 2 Mo, nom généré |

### Public (sans jeton)

| Méthode | Route | Description |
|---|---|---|
| GET | `/api/categories` | Liste des catégories |
| GET | `/api/annonces` | Catalogue : annonces actives avec stock > 0 ; filtres `q`, `categorie_id`, `region`, `localite`, `prix_min`, `prix_max`, `quantite_min`, `disponible` ; tri `date_desc`/`prix_asc`/`prix_desc` (inconnu â†’ 422) ; 12/page |
| GET | `/api/annonces/{id}` | Détail + infos **publiques** du producteur (jamais téléphone/email/adresse, RG12) |

### Administrateur — modération des annonces

| Méthode | Route | Description |
|---|---|---|
| GET | `/api/admin/annonces` | Toutes les annonces, tous statuts, filtrables |
| PATCH | `/api/admin/annonces/{id}/masquer` | `motif` obligatoire, journalisé |
| PATCH | `/api/admin/annonces/{id}/afficher` | Réaffiche une annonce masquée, journalisé |
| DELETE | `/api/admin/annonces/{id}` | Retrait logique, `motif` obligatoire, journalisé |

Le seed contient **12 annonces** (3 régions, toutes catégories, une épuisée).

### Commandes (S3)

| Méthode | Route | Rôle | Description |
|---|---|---|---|
| POST | `/api/commandes` | acheteur | Demande de commande (`annonce_id`, `quantite`) â†’ `en_attente` |
| GET | `/api/acheteur/commandes` | acheteur | Ses commandes, filtre `?statut=` |
| GET | `/api/producteur/commandes` | producteur | Commandes sur ses annonces |
| GET | `/api/commandes/{id}` | parties + admin | Détail + historique ; coordonnées de l'autre partie seulement si `acceptee`/`terminee` (EF-28) |
| PATCH | `/api/commandes/{id}/accepter` | producteur | Transaction + `lockForUpdate` : stock déduit, `prix_convenu` figé, `epuisee` si 0 ; 409 si stock insuffisant |
| PATCH | `/api/commandes/{id}/refuser` | producteur | `motif` obligatoire |
| PATCH | `/api/commandes/{id}/annuler` | acheteur ou producteur | `motif` obligatoire ; restitue le stock si `acceptee` |
| PATCH | `/api/commandes/{id}/confirmer-reception` | acheteur | `acceptee` â†’ `terminee` |
| GET | `/api/admin/commandes` | admin | Lecture seule, filtres `statut`, `region`, `reference` |

Transitions (RG08) : `en_attente → acceptee|refusee|annulee`, `acceptee → terminee|annulee`. Chaque changement écrit `historique_commande` et notifie l'autre partie.

### Besoins d'achat et propositions (S4)

| Méthode | Route | Rôle | Description |
|---|---|---|---|
| POST | `/api/besoins` | acheteur | Publier un besoin (`produit`, `categorie_id`, `quantite`, `unite`, `lieu_livraison`, `date_expiration` future, `budget_indicatif` facultatif) |
| GET | `/api/acheteur/besoins` | acheteur | Ses besoins, `?statut=`, avec `propositions_count` |
| PATCH | `/api/besoins/{id}/annuler` | acheteur | `motif` obligatoire, besoin encore ouvert |
| GET | `/api/besoins/{id}/propositions` | acheteur | Propositions reçues sur son besoin |
| PATCH | `/api/propositions/{id}/retenir` | acheteur | Transaction : proposition retenue, autres refusées, besoin `pourvu`, **commande `en_attente` créée** |
| GET | `/api/besoins` | producteur | Besoins ouverts non expirés ; filtres `q`, `categorie_id`, `region`, `quantite_min` ; tri par date limite |
| GET | `/api/besoins/{id}` | producteur | Détail (404 si clos/expiré) |
| POST | `/api/besoins/{id}/propositions` | producteur | `annonce_id` (la sienne, active), `quantite` â‰¤ stock, `prix_unitaire`, `message` ; 1 proposition/besoin (409) |
| GET | `/api/producteur/propositions` | producteur | Ses propositions et statuts |
| PATCH | `/api/propositions/{id}/retirer` | producteur | Retire une proposition `en_attente` |
| GET | `/api/admin/besoins` | admin | Lecture seule, filtres |

**Expiration** : `php artisan besoins:expirer` passe en `expire` les besoins dont `date_expiration` est dépassée (propositions en attente → `non_retenue`, notification à l'acheteur). Planifié chaque heure : `php artisan schedule:work` en local, `schedule:run` via cron en production. Un besoin échu est aussi traité comme expiré à la lecture.

### Avis, signalements, confiance et indicateurs (S5)

| Méthode | Route | Rôle | Description |
|---|---|---|---|
| POST | `/api/commandes/{id}/avis` | parties à la commande | `note` 1-5, `commentaire` facultatif ; commande `terminee` requise ; 1 avis/auteur (409) |
| GET | `/api/producteurs/{id}/avis` | public | Avis non masqués, `note_moyenne`, `nombre_avis` |
| PATCH | `/api/admin/avis/{id}/masquer` `/afficher` | admin | `motif` obligatoire, journalisé ; aucune modification de contenu (EF-35) |
| POST | `/api/signalements` | tout utilisateur | `annonce_id` **ou** `compte_vise_id` (jamais les deux), `motif`, `description` ; pas d'auto-signalement, pas de doublon ouvert |
| GET | `/api/mes-signalements` | utilisateur | Ses signalements, `?statut=` |
| GET | `/api/admin/signalements` | admin | Tous les signalements, `?statut=` |
| PATCH | `/api/admin/signalements/{id}` | admin | `statut` = `en_cours`/`traite`/`rejete` ; `decision_motif` obligatoire pour `traite`/`rejete` ; journalisé + notification à l'auteur |
| GET | `/api/admin/journal` | admin | Journal d'actions : filtres `action`, `admin_id`, `date_debut`/`date_fin` ; lecture seule |
| GET | `/api/admin/indicateurs` | admin | Comptes par rôle/statut, annonces actives, besoins ouverts, commandes par statut, signalements en attente, avis masqués |
| GET | `/api/producteur/statistiques` | producteur | Annonces actives, commandes par statut, note moyenne, délai moyen de réponse (heures) |
| GET | `/api/notifications` | utilisateur | Les siennes, non lues d'abord |
| PATCH | `/api/notifications/{id}/lue` | destinataire | Marquer lue |
| PATCH | `/api/notifications/tout-lire` | utilisateur | Tout marquer lu |

## Étapes

- **S0** : mise en place — schéma, modèles, seeders, `/api/ping`
- **S1** : comptes, rôles et authentification Sanctum
- **S2** : annonces, catalogue public, modération
- **S3** : commandes et gestion du stock
- **S4** : besoins d'achat et propositions
- **S5 (cette branche)** : avis, signalements, journal, notifications, indicateurs


## Sécurité et démonstration (S6)

- Durcissement : voir `docs/SECURITE.md` et `docs/API.md`.
- Jeu de données jury : `php artisan db:seed --class=DemoSeeder` (comptes `@demo.tg`, mot de passe `Demo2026!`).
- Rejouer la collection : `npx newman run postman/Terrovia.postman_collection.json -e postman/local.postman_environment.json` (ou import dans Postman).
- Rate limiting : 6/min sur connexion/inscription, 60/min global par utilisateur/IP.
- CORS : définir `FRONTEND_URL` dans `.env`.

## Front web (F1 + F2 + F3)

- Pages Blade + Tailwind 4 (Vite) + Alpine.js : voir `docs/FRONT.md`.
- `npm install && npm run dev` (ou `npm run build`) + `php artisan serve`.
- Auth front = session Laravel + Sanctum stateful ; aucun jeton côté client.
- Captures : `docs/captures/` (3 largeurs : 1440 / 834 / 390).
- F1 : pages publiques (accueil, catalogue, annonce, producteur, auth, profil, erreurs).
- F2 : espaces acheteur et producteur (tableaux de bord, commandes, besoins,
  annonces, propositions, notifications) — protégés par rôle, 403 HTML.
- F3 : administration (tableau de bord, utilisateurs, annonces, modération,
  commandes, journal, stocks) — rôle `admin` uniquement ; remise à zéro démo
  via `php artisan terrovia:reinitialiser-demo`.
- Tests : `php artisan test` (FrontTest + FrontEspaceTest + FrontAdminTest).
- Parcours E2E : `node parcours-f2.mjs` (acheteur→producteur) et
  `node parcours-admin.mjs` (admin : suspendre/réactiver/journal).
- Captures : `captures-f2.mjs` et `captures-f3.mjs`.
