# API REST de press-it

Les dépôts de linge (`orders`) sont disponibles en JSON, en deux versions. Les pages web et l'API utilisent les mêmes classes de modèle (`OrderRepository`) et la même validation (`OrderValidator`).

| Version | État | Adresse de base | Retrait |
|---------|------|-----------------|---------|
| v1 | **dépréciée** | `/api/v1` | le 30 juin 2027 à 23:59:59 GMT |
| v2 | stable | `/api/v2` | — |

## 1. Utilisation

**Connexion.** L'API utilise la session du site : connectez-vous une fois, puis gardez le cookie. Le compte doit avoir une adresse e-mail vérifiée. Comptes de démonstration (mot de passe `Pressing2026!`) : `employe@press-it.test`, `gestionnaire@press-it.test`, `admin@press-it.test`.

```bash
BASE=http://localhost:8000
TOKEN=$(curl -s -c cookies.txt $BASE/login | grep -o 'name="_csrf" value="[a-f0-9]*"' | sed 's/.*value="//;s/"//')
curl -s -b cookies.txt -c cookies.txt -o /dev/null \
  --data-urlencode "_csrf=$TOKEN" --data-urlencode "email=employe@press-it.test" \
  --data-urlencode "password=Pressing2026!" $BASE/login
```

Les exemples suivants utilisent `-b cookies.txt`. Sans connexion, toute route répond `401`.

**Règles communes**

- Corps JSON obligatoire pour `POST` et `PUT`, avec l'en-tête `Content-Type: application/json` (sinon `415`).
- Les montants sont en Ariary (Ar), les dates au format `AAAA-MM-JJ`.
- Les prix des lignes viennent toujours de la base ; ils ne sont jamais lus dans la requête.
- Un employé ne modifie que ses propres dépôts ; la gestion (gestionnaire, administrateur) peut tout modifier, annuler et supprimer.

**Corps d'un dépôt (`POST` et `PUT`)**

```json
{
  "customer_id": 1,
  "deposit": 1000,
  "pickup_date": "2030-01-01",
  "lines": [ { "product_id": 1, "quantity": 2 } ]
}
```

`PUT` accepte aussi le champ `status` (`deposited`, `processing`, `ready`, `collected`, `cancelled`). Les passages permis sont ceux du site : déposé → en traitement → prêt → retiré ; l'annulation est réservée à la gestion. Un dépôt prêt, retiré ou annulé n'accepte plus que `{ "status": "..." }`.

## 2. Codes de retour

| Code | Sens |
|------|------|
| 200 | Lecture ou modification réussie |
| 201 | Création réussie (en-tête `Location`) |
| 204 | Suppression réussie (sans corps) |
| 400 | Données invalides, JSON illisible |
| 401 | Connexion requise |
| 403 | Droit insuffisant, adresse e-mail non vérifiée, dépôt non modifiable |
| 404 | Dépôt, route ou version inexistants |
| 405 | Verbe non autorisé (en-tête `Allow`) |
| 415 | `Content-Type: application/json` manquant |
| 500 | Erreur interne (sans détail technique) |

## 3. Routes

Les routes sont les mêmes dans les deux versions : remplacez `v1` par `v2`.

| Verbe | Adresse | Description | Succès | Échecs |
|-------|---------|-------------|--------|--------|
| GET | `/api/v1/orders` | Liste des dépôts | 200 | 401 |
| GET | `/api/v1/orders/{id}` | Un dépôt avec ses lignes | 200 | 401, 404 |
| POST | `/api/v1/orders` | Créer un dépôt | 201 | 400, 401, 415 |
| PUT | `/api/v1/orders/{id}` | Modifier un dépôt ou son statut | 200 | 400, 401, 403, 404, 415 |
| DELETE | `/api/v1/orders/{id}` | Mettre à la corbeille (gestion) | 204 | 401, 403, 404 |

### Exemples v1

```bash
curl -i -b cookies.txt $BASE/api/v1/orders/1
```
```
HTTP/1.1 200 OK
Deprecation: true
Sunset: Wed, 30 Jun 2027 23:59:59 GMT
Link: </api/v2/orders/1>; rel="successor-version"
Content-Type: application/json

{"id":1,"customer_id":10,"customer_name":"Mamy Rivo","status":"collected","deposit":0,"total":7500,
 "pickup_date":"2026-11-23","created_at":"2026-11-20 09:12:00",
 "lines":[{"product_id":1,"product_name":"Lavage et repassage chemise","quantity":1,"unit_price":3000}]}
```

```bash
curl -i -b cookies.txt -X POST $BASE/api/v1/orders -H "Content-Type: application/json" \
  -d '{"customer_id":1,"deposit":1000,"pickup_date":"2030-01-01","lines":[{"product_id":1,"quantity":2}]}'
# 201 Created, Location: /api/v1/orders/42

curl -i -b cookies.txt -X PUT $BASE/api/v1/orders/42 -H "Content-Type: application/json" -d '{"status":"processing"}'
# 200 OK : le dépôt avec son nouveau statut

curl -i -b cookies.txt -X DELETE $BASE/api/v1/orders/42          # 204 No Content (compte de la gestion)

curl -s -b cookies.txt -X POST $BASE/api/v1/orders -H "Content-Type: application/json" -d '{"customer_id":1,"deposit":-5}'
# 400 {"erreur":"deposit : L'acompte : nombre entier entre 0 et 100000000."}

curl -s -b cookies.txt $BASE/api/v1/orders/99999                 # 404 {"erreur":"Dépôt introuvable."}
```

### Exemples v2

```bash
curl -s -b cookies.txt "$BASE/api/v2/orders?page=2&limite=5&statut=ready"
```
```json
{
  "data": [
    { "id": 23, "customer_id": 3, "customer_name": "Soa Lalaina", "status": "ready",
      "deposit": { "valeur": 0, "devise": "MGA" }, "total": { "valeur": 60000, "devise": "MGA" },
      "date_retrait": "2026-11-26", "date_depot": "2026-11-23 10:05:00" }
  ],
  "meta": { "page": 2, "limite": 5, "total": 7, "pages": 2 }
}
```

`GET /api/v2/orders/{id}` renvoie `{ "data": { ... , "lines": [...] } }`. Paramètres de la liste : `page` (1 par défaut), `limite` (10 par défaut, 100 au maximum), `statut` (un statut, ou `pending` = déposé ou en traitement, `not_cancelled` = tous sauf annulés).

```bash
curl -s -b cookies.txt -X POST $BASE/api/v2/orders -H "Content-Type: application/json" -d '{"customer_id":1,"deposit":-5}'
```
```json
{ "erreur": { "code": "VALIDATION", "message": "Les données envoyées ne sont pas valides.",
  "champs": { "deposit": "L'acompte : nombre entier entre 0 et 100000000.", "pickup_date": "La date de retrait : date non valide.", "lines": "Ajoutez au moins une ligne." } } }
```

Codes d'erreur de la v2 : `VALIDATION`, `INVALID_JSON`, `UNAUTHENTICATED`, `FORBIDDEN`, `EMAIL_NOT_VERIFIED`, `NOT_EDITABLE`, `NOT_FOUND`, `METHOD_NOT_ALLOWED`, `UNSUPPORTED_MEDIA_TYPE`, `INTERNAL_ERROR`.

## 4. Différences entre la v1 et la v2

| # | Changement | v1 | v2 |
|---|------------|----|----|
| 1 | Enveloppe de la réponse | `[ {...}, {...} ]` | `{ "data": [...], "meta": {...} }` (un dépôt : `{ "data": {...} }`) |
| 2 | Noms des champs date | `created_at`, `pickup_date` | `date_depot`, `date_retrait` |
| 3 | Forme des montants (`deposit`, `total`, `unit_price`) | `7500` | `{ "valeur": 7500, "devise": "MGA" }` |
| 4 | Pagination | aucune (tous les dépôts) | `?page=1&limite=10` + `meta` |
| 5 | Filtre | aucun | `?statut=ready` |
| 6 | Format d'erreur | `{ "erreur": "..." }` | `{ "erreur": { "code", "message", "champs" } }` |

Les corps envoyés (`POST`, `PUT`) sont identiques dans les deux versions. Seules les réponses changent.

## 5. Calendrier

| Date | Événement |
|------|-----------|
| 15 décembre 2026 | Publication de la v2. La v1 est dépréciée : ses réponses portent `Deprecation: true`, `Sunset` et `Link`. |
| 30 juin 2027 | Retrait de la v1 (`Sunset: Wed, 30 Jun 2027 23:59:59 GMT`). |

## 6. Migrer de la v1 vers la v2

1. Remplacez `/api/v1` par `/api/v2` dans les adresses.
2. Lisez les dépôts dans `data` (et `meta` pour la pagination).
3. Renommez `created_at` et `pickup_date` en `date_depot` et `date_retrait`.
4. Lisez les montants dans `valeur` (la devise est `MGA`).
5. Lisez les erreurs dans `erreur.message` et `erreur.champs`.
