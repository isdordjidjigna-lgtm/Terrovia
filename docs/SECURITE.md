# Sécurité — Terrovia API

Chaque protection, la règle du cahier des charges couverte et le test qui la prouve.

| Protection | Implémentation | Règle | Test |
|---|---|---|---|
| Authentification par jeton | Laravel Sanctum, route `auth:sanctum` | S1 | `AuthentificationTest` |
| Expiration des jetons | `sanctum.expiration = 1440 min (24 h)` | S6 | `SecuriteTest::test_cors_origine_unique_et_sanctum_24h` |
| Révocation à la déconnexion | `POST /api/deconnexion` supprime le jeton courant | S1 | `AuthentificationTest` |
| Révocation + blocage compte suspendu | middleware `compte.actif` (403 même avec jeton valide) | correctif S2b | `AdminComptesTest`, `SecuriteTest::test_jeton_suspendu_403` |
| Rôles | middleware `role:producteur|acheteur|admin` → 403 JSON | S1 | `AuthentificationTest`, `SecuriteTest` |
| IDOR | contrôleurs vérifient propriétaire/partie ; tests dédiés | RG05/RG06 | `SecuriteTest::test_idor_*` |
| Audit routes | toutes les routes `/api` protégées → 401 sans jeton | S6 | `SecuriteTest::test_toutes_les_routes_protegees` |
| Rate limiting | `throttle:6,1` inscription/connexion ; `throttle:api` global 60/min | S1/S6 | `SecuriteTest::test_limitation_globale` |
| Mots de passe | cast `hashed` ; min 8 + `confirmed` + liste de courants refusée | S6 | `SecuriteTest::test_mot_de_passe_*` |
| Mass assignment | seuls les champs validés par Form Requests sont remplis | S6 | `SecuriteTest::test_mass_assignment_*` |
| Injection SQL | Eloquent + `where` paramétrés ; `q` testé avec `' OR 1=1 --` | ENF | `CatalogueTest`, Postman jury 06 |
| XSS | textes stockés bruts, échappés côté front | ENF | Postman jury 07 |
| Upload photo | `image` + `mimetypes:image/jpeg,image/png` (contenu réel) + 2 Mo, nom généré | S2/S6 | `SecuriteTest::test_photo_php_renomme_jpg_refuse` |
| Coordonnées privées | jamais exposées avant `acceptee`/`terminee` (EF-28/RG12) | EF-28 | `CommandeTest`, `SecuriteTest` |
| Erreurs JSON sans fuite | `APP_DEBUG=false` ; test 500/404 sans trace/SQL | S2c | `ErreursSansTraceTest` |
| En-têtes sécurité | `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, HSTS si HTTPS, `Cache-Control: no-store` | S6 | `SecuriteTest::test_en_tetes_securite` |
| CORS | `config/cors.php` : origine unique via `FRONTEND_URL` | S6 | `SecuriteTest::test_cors_*` |
| Journal d'audit | toute action admin → `journal_action` (lecture seule) | EF-36/ENF-11 | `ConfianceTest::test_actions_admin_*` |
| Secrets | `.env` dans `.gitignore`, rien de commité ; mot de passe jamais dans les réponses | S0/S6 | `SecuriteTest::test_mot_de_passe_jamais_dans_les_reponses` |

## Failles corrigées en S6

1. **Jetons sans expiration** → `sanctum.expiration = 24 h`.
2. **Pas de rate limiting global** → 60 req/min par utilisateur ou IP.
3. **CORS `*` implicite** → `config/cors.php` avec `FRONTEND_URL` unique.
4. **Absence d'en-têtes de sécurité** → middleware `ForcerJsonApi` les ajoute.
5. **Upload : extension seule vérifiée** → `mimetypes` sur le contenu réel.
6. **Mots de passe courants acceptés** → liste de refus à l'inscription.
7. **Prix de proposition ignoré** → `prix_convenu` = `proposition.prix_unitaire` (correctif S4).
8. **Requêtes sans `Accept` → 500** (S4) → `ForcerJsonApi` (corrigé en S4).

## Failles connues restantes

- `Password::uncompromised()` ( HaveIBeenPwned ) non utilisé : nécessite Internet.
- `composer audit` non exécuté (packagist inaccessible au moment du dev) — à lancer quand le réseau est disponible.
- Verrou `lockForUpdate` non testé en concurrence réelle (SQLite en tests) — couvert par InnoDB en production.
