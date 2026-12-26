# API Terrovia — Référence

Base : `{{base_url}}/api` — réponses JSON en français. Auth : `Authorization: Bearer <jeton>` (Sanctum, 24 h).

## Publiques

| Méthode | Route | Description |
|---|---|---|
| GET | `/ping` | Santé `{ "statut": "ok" }` |
| POST | `/inscription` | `nom`, `telephone` ou `email`, `mot_de_passe`+confirmation (8 min, pas de mot de passe courant), `role` producteur/acheteur, `type_acheteur` si acheteur, `ville`, `region` |
| POST | `/connexion` | `identifiant` (téléphone ou email) + `mot_de_passe` → token. 401 identifiants, 403 suspendu. 6/min |
| GET | `/categories` | Catégories |
| GET | `/annonces` | Catalogue : `q`, `categorie_id`, `region`, `localite`, `prix_min/max`, `quantite_min`, `disponible`, `tri=date_desc|prix_asc|prix_desc`. 12/page |
| GET | `/annonces/{id}` | Détail + producteur public (nom, ville, région, profil, `note_moyenne`) |
| GET | `/producteurs/{id}/avis` | Avis publics + moyenne |

## Compte (authentifié)

| Méthode | Route | Description |
|---|---|---|
| POST | `/deconnexion` | Révoque le jeton courant |
| GET/PUT | `/moi` | Profil ; champs producteur sous `profil.*` |
| GET | `/notifications` | Non lues d'abord |
| PATCH | `/notifications/{id}/lue`, `/notifications/tout-lire` | Lu |
| POST | `/signalements` | `annonce_id` XOR `compte_vise_id`, `motif`, `description` |
| GET | `/mes-signalements` | `?statut=` |

## Acheteur (`role:acheteur`)

`POST /commandes` (annonce_id, quantite) · `GET /acheteur/commandes` · `PATCH /commandes/{id}/confirmer-reception` · `POST /besoins` · `GET /acheteur/besoins` · `PATCH /besoins/{id}/annuler` · `GET /besoins/{id}/propositions` · `PATCH /propositions/{id}/retenir` · `POST /commandes/{id}/avis` (toute partie)

## Producteur (`role:producteur`)

`POST/GET /annonces` (gestion : `PUT /annonces/{id}`, `PATCH …/quantite`, `DELETE` → `retiree`, `POST …/photo`) · `GET /producteur/commandes` · `PATCH /commandes/{id}/accepter|refuser` · `GET /besoins` (ouverts) · `GET /besoins/{id}` · `POST /besoins/{id}/propositions` · `GET /producteur/propositions` · `PATCH /propositions/{id}/retirer` · `GET /producteur/statistiques`

## Admin (`role:admin`)

`GET /admin/utilisateurs` + `PATCH …/suspendre|reactiver` (motif) · annonces : `GET /admin/annonces`, `masquer|afficher|DELETE` (motif) · `GET /admin/commandes` · `GET /admin/besoins` · `PATCH /admin/avis/{id}/masquer|afficher` (motif) · `GET /admin/signalements` + `PATCH …/{id}` (`en_cours|traite|rejete`, `decision_motif` pour traite/rejete) · `GET /admin/journal` (filtres action/admin/période) · `GET /admin/indicateurs`

## Codes d'erreur

`401` non authentifié · `403` interdit/rôle/compte suspendu · `404` introuvable · `405` verbe · `409` conflit (transition, doublon, stock) · `422` validation · `429` trop de requêtes.
