# API REST — mini-agenda

Ce projet expose ses données en **API JSON**, consommée ensuite par le front-end
(JavaScript `fetch`) et utilisable avec **Postman**, **curl** ou toute autre application.

## Principes

| Sujet | Comportement |
|---|---|
| Base URL | `http://localhost:8000/api` |
| Format | JSON (`Accept: application/json`) |
| Authentification | Session du navigateur (cookie) — être connecté, sinon `401 {"message":"Unauthenticated."}` |
| CSRF | Header `X-CSRF-TOKEN` requis pour `POST` / `PUT` / `DELETE` (token fourni par le meta tag du layout) |
| Validation | Échec → `422` avec `{ "message": ..., "errors": { "champ": ["message"] } }` |
| Pagination | `?page=1` et `?per_page=5` (max 100), réponse type `LengthAwarePaginator` |

Fichiers clés :

- Routes : `routes/api.php` (enregistrées dans `bootstrap/app.php`)
- Contrôleurs : `app/Http/Controllers/Api/{EventController, CategoryController, StatsController}.php`
- Client JS consommé par les vues : `public/js/api.js` (`window.apiClient`)
- Tests : `tests/Feature/Http/Controllers/Api/`

## Endpoints

### Événements

| Méthode | URI | Description | Réponse |
|---|---|---|---|
| `GET` | `/api/events` | Liste paginée. Filtres : `?search=...&category_id=...&per_page=...` (`search` porte sur le titre et le lieu) | `200` |
| `GET` | `/api/events/{id}` | Détails d'un événement (`data.category` inclus) | `200` |
| `POST` | `/api/events` | Création (`titre`, `date`, `lieu` requis) | `201` + header `Location` |
| `PUT` | `/api/events/{id}` | Modification complète | `200` |
| `PATCH` | `/api/events/{id}` | Modification partielle (seuls les champs envoyés sont mis à jour) | `200` |
| `DELETE` | `/api/events/{id}` | Suppression | `204` (sans contenu) |
| `GET` | `/api/events/{id}/insights` | Jour férié et météo de l’événement (voir intégrations externes) | `200` |

### Catégories

| Méthode | URI | Description | Réponse |
|---|---|---|---|
| `GET` | `/api/categories` | Liste avec `events_count` (tri par nom) | `200` |
| `GET` | `/api/categories/{id}` | Catégorie + ses événements | `200` |

### Statistiques

| Méthode | URI | Description | Réponse |
|---|---|---|---|
| `GET` | `/api/stats` | `total_events`, `total_categories`, `upcoming_events` | `200` |

## Intégrations externes

Le projet consomme deux APIs publiques, sans clé d’API :

| API | Usage | Cache |
|---|---|---|
| [calendrier.api.gouv.fr](https://calendrier.api.gouv.fr/jours-feries/) | Savoir si une date est un jour férié français | 1 jour par année |
| [Open-Meteo](https://open-meteo.com/) | Géocodage du lieu + prévision météo du jour de l’événement | Géocodage 30 jours, météo 3 heures |

Elles sont encapsulées dans `app/Services/FrenchHolidayService.php` et
`app/Services/OpenMeteoService.php`. Les URLs et timeouts se configurent via
`config/services.php` (variables `OPEN_METEO_*` et `JOURS_FERIES_*`).

Comportement en cas d’indisponibilité : l’application **ne plante pas**. Les
services renvoient `null` et l’interface masque simplement le bloc concerné.
La météo n’est proposée que pour les événements situés dans les 14 prochains
jours, et uniquement si le lieu peut être géocodé.

Exemple de réponse :

```json
{
  "data": {
    "event_id": 1,
    "holiday": { "date": "2026-12-25", "name": "Jour de Noël" },
    "weather": {
      "location": "Paris",
      "country": "France",
      "date": "2026-12-25",
      "weather_code": 3,
      "label": "Couvert",
      "icon": "☁️",
      "temperature_max": 8.4,
      "temperature_min": 2.1,
      "precipitation_probability": 40
    }
  }
}
```

## Exemples avec curl

> En terminal, ajoute `-b cookies.txt` / `-c cookies.txt` pour conserver la session,
> ou connecte-toi d'abord sur `/login` depuis le même navigateur.

```bash
# Liste avec recherche et filtre
curl "http://localhost:8000/api/events?search=Réunion&category_id=1&per_page=5"

# Statistiques
curl http://localhost:8000/api/stats

# Création (le token CSRF provient du meta tag "csrf-token" du HTML)
curl -X POST http://localhost:8000/api/events \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -H "X-CSRF-TOKEN: <token>" \
  -d '{"titre":"Réunion","date":"2026-12-01","lieu":"Salle 1"}'

# Modification
curl -X PUT http://localhost:8000/api/events/1 \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -H "X-CSRF-TOKEN: <token>" \
  -d '{"titre":"Réunion (maj)","date":"2026-12-01","lieu":"Salle 1"}'

# Modification partielle (seul le titre change)
curl -X PATCH http://localhost:8000/api/events/1 \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -H "X-CSRF-TOKEN: <token>" \
  -d '{"titre":"Nouveau titre"}'

# Suppression
curl -X DELETE http://localhost:8000/api/events/1 \
  -H "Accept: application/json" -H "X-CSRF-TOKEN: <token>"
```

## Consommation côté front-end

Le layout `resources/views/layouts/app.blade.php` charge `public/js/api.js`, qui
expose `window.apiClient` (`get`, `post`, `put`, `delete`) : en-têtes JSON + CSRF,
session incluse automatiquement, décodage JSON et gestion des erreurs (redirection
vers `/login` si `401`).

Deux pages consomment l'API :

- **Tableau de bord** (`events/dashboard.blade.php`) : les compteurs sont actualisés
  via `GET /api/stats` au chargement et avec le bouton « Recharger via l'API ».
- **Liste des événements** (`events/index.blade.php`) : la recherche, le filtre par
  catégorie, la pagination et la suppression passent par `GET/DELETE /api/events`
  (badge « ✓ Données chargées via l'API REST »). Sans JavaScript, le rendu serveur
  Blade classique reste utilisé (amélioration progressive).

## Tests

```bash
php artisan test tests/Feature/Http/Controllers/Api
php artisan test tests/Feature/Services
```

31 tests couvrent l'authentification (`401`), la liste, la pagination, les filtres,
la validation (`422`), la création (`201`), la modification (`PUT` et `PATCH`),
la suppression (`204`), les statistiques et les intégrations externes.
Les services sont testés avec `Http::fake()` : aucun appel réseau réel n’est fait
pendant la suite de tests.
