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

## Installation

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
php artisan serve
```

L'API est alors disponible sur `http://localhost:8000`.

Vérification rapide : `GET /api/ping` répond `{"statut":"ok"}`.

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

## Étapes

- **S0 (cette branche)** : mise en place — schéma, modèles, seeders, `/api/ping`
- **S1** : authentification Sanctum et routes métier
