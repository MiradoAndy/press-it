# Suivi — TP Webservices REST avec versions

**Binôme** : ETU004356-ETU004103
**Classe / promotion** : P18-A
**Dépôt Git** : https://github.com/MiradoAndy/press-it.git

> Remplissez ce fichier au fil du TP, après chaque partie. Il sera récupéré en fin de séance.
> Statuts possibles : `À faire` · `En cours` · `Fait` · `Bloqué`

---

## 1. Avancement

| Partie | Intitulé | Statut | Temps passé (min) | Commit (hash court) |
|--------|----------|--------|-------------------|---------------------|
| 0 | Préparation | Fait | | 9e2187b |
| 1 | Isoler le modèle | Fait | | 982e1c9 |
| 2 | Première route API v1 | Fait | | f20776d |
| 3 | Codes HTTP et erreurs JSON | Fait | | 5e0341e |
| 4 | POST, PUT, DELETE | Fait | | c32db02 |
| 5 | Validation et format d'erreur v1 | Fait | | 2532aa4 |
| 6 | Pourquoi versionner (exercice) | Fait | | 44da539 |
| 7 | Version 2 | Fait | | c0788bb (test v1), e5bd1f1 (v2) |
| 8 | Dépréciation de la v1 | Fait | | f0e332f |
| 9 | Documentation | Fait | | afe06e4 |
| 10 | Facultatif | Fait | | de0783d |

---

## 2. Preuves de fonctionnement

Collez, pour chaque partie terminée, la commande `curl` utilisée et les premières lignes de la réponse (code de statut compris).

### Partie 2 — `GET /api/v1/commandes`

```
$ curl -i -b cookies.txt http://localhost:8000/api/v1/orders
HTTP/1.1 200 OK
Content-Type: application/json

[{"id":1,"customer_id":10,"customer_name":"Mamy Rivo","status":"collected","deposit":0,"total":7500,"pickup_date":"2026-11-23","created_at":"2026-11-20 09:12:00"},{"id":2,"customer_id":7,...
```

### Partie 3 — 404 JSON

```
$ curl -i -b cookies.txt http://localhost:8000/api/v1/orders/99999
HTTP/1.1 404 Not Found
Content-Type: application/json

{"erreur":"Dépôt introuvable."}

$ curl -i -b cookies.txt http://localhost:8000/api/v1/inconnu
HTTP/1.1 404 Not Found
Content-Type: application/json

{"erreur":"Route introuvable."}
```

### Partie 4 — POST / PUT / DELETE

```
POST   /api/v1/orders       -> 201 Created, Location: /api/v1/orders/42
PUT    /api/v1/orders/42    -> 200 OK  (acompte 2000, puis {"status":"processing"})
DELETE /api/v1/orders/42    -> 204 No Content (compte de la gestion) ; 403 pour un employé
(réponses complètes : tests/reference/v1/07-creation à 17-suppression)
```

### Partie 5 — Validation (400)

```
$ curl -i -b cookies.txt -X POST http://localhost:8000/api/v1/orders \
  -H "Content-Type: application/json" -d '{"customer_id":1,"deposit":-5}'
HTTP/1.1 400 Bad Request
Content-Type: application/json

{"erreur":"deposit : L'acompte : nombre entier entre 0 et 100000000."}
```

### Partie 7 — Liste v2 avec pagination et filtre

```
$ curl -s -b cookies.txt "http://localhost:8000/api/v2/orders?page=2&limite=5"
{"data":[{"id":6,"customer_id":2,"customer_name":"Rasoa Marie","status":"cancelled",
  "deposit":{"valeur":0,"devise":"MGA"},"total":{"valeur":55000,"devise":"MGA"},
  "date_retrait":"2026-11-26","date_depot":"2026-11-23 10:05:00"}, ...],
 "meta":{"page":2,"limite":5,"total":41,"pages":9}}

$ curl -s -b cookies.txt "http://localhost:8000/api/v2/orders?statut=ready&limite=3"   # 3 dépôts « ready » seulement
```

### Partie 8 — En-têtes de dépréciation sur la v1

```
$ curl -i -b cookies.txt http://localhost:8000/api/v1/orders/1
HTTP/1.1 200 OK
Deprecation: true
Sunset: Wed, 30 Jun 2027 23:59:59 GMT
Link: </api/v2/orders/1>; rel="successor-version"
Content-Type: application/json

$ curl -i -b cookies.txt http://localhost:8000/api/v2/orders/1     # aucun en-tête Deprecation
$ curl -i -b cookies.txt http://localhost:8000/api/v9/orders       # 404 JSON, sans Deprecation
```

---

## 3. Exercice de la partie 6 : classement des changements

| # | Changement | Compatible ou cassant | Justification (1 phrase) |
|---|------------|-----------------------|--------------------------|
| 1 | Ajouter le champ `email` | compatible | Un client qui ignore ce champ continue de lire les autres comme avant. |
| 2 | Renommer `date_cmd` en `date_commande` | cassant | Un client qui lit `date_cmd` ne trouve plus rien. |
| 3 | Passer `montant` à un objet `{valeur, devise}` | cassant | Un client qui attend un nombre reçoit un objet et ne peut plus calculer. |
| 4 | Ajouter le paramètre facultatif `?statut=` | compatible | Sans le paramètre, la réponse est exactement la même qu'avant. |
| 5 | Entourer la liste d'un objet `{ "data": [...] }` | cassant | Un client qui parcourt un tableau reçoit un objet. |
| 6 | Renvoyer 404 au lieu d'une liste vide | cassant | Un client traite le 404 comme une erreur alors qu'une liste vide est un cas normal. |

---

## 4. Questions de réflexion

**Partie 2 — Que renvoie l'API quand la table est vide ? Est-ce du JSON valide ?**

Elle renvoie `[]` avec le code 200 (en v2, `{"data":[],"meta":{...,"total":0}}`). C'est du JSON valide : une liste vide est un cas normal, pas une erreur.

**Partie 7 — Pourquoi n'est-il pas nécessaire de dupliquer le SQL entre la v1 et la v2 ?**

Le SQL est dans `OrderRepository`, appelé par les deux contrôleurs. Les versions ne diffèrent que par le présentateur (forme d'un dépôt) et l'enveloppe de la réponse.

**Partie 7 — Où modifier le code si une nouvelle règle de validation apparaît ? Combien de fichiers sont concernés ?**

Dans `OrderValidator`, un seul fichier : le formulaire web, la v1 et la v2 l'appellent. Un fichier de plus ne serait nécessaire que si le format des messages d'erreur changeait.

**Partie 7 — Quel changement du cahier aurait pu être ajouté à la v1 sans la casser ? Pourquoi ne l'a-t-on pas fait ?**

Le filtre `?statut=` : facultatif, il ne change rien pour un client qui ne l'envoie pas. On ne l'a pas fait pour garder la v1 figée, vérifiée octet par octet par `tests/v1.sh`, et regrouper les nouveautés dans la v2. La pagination, elle, aurait été cassante dès qu'elle s'applique par défaut.

---

## 5. Test de non-régression de la v1

| Appel testé | Réponse identique avant/après la v2 ? (oui/non) | Si non, correction apportée |
|-------------|-----------------------------------------------|-----------------------------|
| Liste | oui | — |
| Un élément | oui | — |
| Élément inexistant (404) | oui | — |
| Création | oui | — |
| Validation (400) | oui | — |
| Suppression | oui | — |

---

## 6. Difficultés rencontrées

| Partie | Difficulté | Solution trouvée (ou question restée ouverte) |
|--------|------------|-----------------------------------------------|
| 3 | Un verbe refusé (PATCH sur /orders/{id}) annonçait seulement « DELETE, OPTIONS » dans Allow : FlightPHP ne garde que la dernière route de l'adresse | Liste des verbes écrite à part pour chaque adresse (`Response::allowedMethods`), vérifiée par `tests/v1.sh` |
| 7 | Les réponses de référence changeaient chaque jour (dates relatives des données de démonstration) et à chaque exécution (identifiants) | Dates masquées dans les enregistrements et serveur jetable sur une base neuve : identifiants identiques à chaque fois |
| 7 | La barre de débogage Tracy s'ajoutait aux réponses sans corps ou en HTML | `APP_DEBUG=false` dans les scripts de test |
| 3 | Une adresse de version inexistante (/api/v9) répondait avec le format d'erreur de la v2 | Le format détaillé n'est réservé qu'à /api/v2 |

---

## 7. Usage de l'IA

L'IA est autorisée. Notez chaque usage significatif.

| Partie | Outil utilisé | Demande formulée (résumé) | Réponse utilisée telle quelle, adaptée ou rejetée ? | Vérification faite (test, lecture, curl) |
|--------|---------------|---------------------------|------------------------------------------------------|-------------------------------------------|
| 1 | Claude Code | Extraire la validation d'un dépôt du contrôleur vers une classe partagée | Adaptée (même code, déplacé) | `composer check` : pages web inchangées |
| 2 à 5 | Claude Code | Routes /api/v1 (lecture, écriture), erreurs JSON, validation | Adaptée : droits, transitions de statut et corbeille du site reprises | `tests/v1.sh`, tests de bout en bout, lecture du code |
| 7 à 8 | Claude Code | Version 2, présentateurs, en-têtes de dépréciation | Adaptée | `tests/v1.sh` (v1 inchangée), `tests/v2.sh`, `curl -i` |
| 9 | Claude Code | Rédiger docs/API.md | Adaptée : exemples refaits avec de vraies réponses | Appels `curl` rejoués |

Question : citez une proposition de l'IA que vous avez dû corriger, et expliquez l'erreur.

La première version de l'en-tête `Allow` (erreur 405) reprenait les verbes que FlightPHP trouve pour l'adresse. Or, pour `PATCH /api/v1/orders/42`, il n'annonçait que « DELETE, OPTIONS » alors que l'adresse accepte aussi GET et PUT. Le test `tests/v1.sh` l'a montré ; la liste des verbes est maintenant écrite pour chaque adresse. Autre correction : toute version supérieure à 1 recevait le format d'erreur de la v2, y compris `/api/v9`.

---

## 8. Répartition du travail dans le binôme

| Membre | Parties principalement réalisées | Parties relues ou testées pour l'autre |
|--------|----------------------------------|----------------------------------------|
| MiradoAndy | 0, 2, 4, 6, 7 (version 2), 9, README | 1, 3, 5, 8 |
| Kanty753 | 1, 3, 5, 7 (test de non-régression), 8, 10 | 2, 4, 6, 9 |

---

## 9. Bilan

**Trois notions retenues :**

1. Une API se juge d'abord par ses codes de statut (200, 201, 204, 400, 401, 403, 404, 405) et par des erreurs en JSON.
2. Un changement de format est cassant : on le met dans une nouvelle version, avec un présentateur par version, et on annonce le retrait de l'ancienne par des en-têtes.
3. Une réponse de référence enregistrée, puis comparée avec `diff`, prouve que la v1 n'a pas changé d'un octet.

**Une chose à améliorer dans votre API si vous aviez deux heures de plus :**

Une authentification par jeton, pour les programmes qui n'ont pas de navigateur (aujourd'hui, l'API repose sur la session de connexion du site), et des tests PHPUnit de chaque présentateur.


