# Lighthouse — performances mobile

Mesuré avec `lighthouse@12` (preset `perf`, form-factor mobile, Chrome
headless) contre `php artisan serve` en local. Machine de dev lente :
les temps absolus sont pessimistes ; les notes restent indicatives.

| Page | Score perf | FCP | LCP | TBT | CLS | Speed Index |
|---|---|---|---|---|---|---|
| `/` (accueil) | **96 / 100** | 2,3 s | 2,3 s | 0 ms | 0 | 2,3 s |
| `/catalogue` | **70 / 100** | 4,7 s | 4,7 s | 140 ms | 0 | 4,8 s |

## Lecture

- **Accueil** : excellent score. Page rendue côté serveur, peu de JS.
- **Catalogue** : plus lent — la page est un shell Blade qui charge les
  annonces via `fetch /api/annonces` après le premier rendu (double
  aller-retour serveur lent en local). En conditions réelles (réseau +
  serveur corrects) l'écart se réduit ; pistes d'amélioration si besoin :
  pré-rendu serveur des 12 premières annonces, ou cache de la réponse API.

Commande pour rejouer :

```bash
npx lighthouse@12 http://localhost:8000/ --preset=perf \
  --form-factor=mobile --screenEmulation.mobile \
  --max-wait-for-load=180000 --chrome-flags="--headless=new --no-sandbox"
```
