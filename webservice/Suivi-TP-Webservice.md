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
| 0 | Préparation | À faire | | |
| 1 | Isoler le modèle | À faire | | |
| 2 | Première route API v1 | À faire | | |
| 3 | Codes HTTP et erreurs JSON | À faire | | |
| 4 | POST, PUT, DELETE | À faire | | |
| 5 | Validation et format d'erreur v1 | À faire | | |
| 6 | Pourquoi versionner (exercice) | À faire | | |
| 7 | Version 2 | À faire | | |
| 8 | Dépréciation de la v1 | À faire | | |
| 9 | Documentation | À faire | | |
| 10 | Facultatif | À faire | | |

---

## 2. Preuves de fonctionnement

Collez, pour chaque partie terminée, la commande `curl` utilisée et les premières lignes de la réponse (code de statut compris).

### Partie 2 — `GET /api/v1/commandes`

```
(commande + réponse)
```

### Partie 3 — 404 JSON

```
(commande + réponse)
```

### Partie 4 — POST / PUT / DELETE

```
(commandes + codes de statut obtenus)
```

### Partie 5 — Validation (400)

```
(commande + réponse)
```

### Partie 7 — Liste v2 avec pagination et filtre

```
(commande + réponse)
```

### Partie 8 — En-têtes de dépréciation sur la v1

```
(commande + en-têtes reçus)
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
| Liste | | |
| Un élément | | |
| Élément inexistant (404) | | |
| Création | | |
| Validation (400) | | |
| Suppression | | |

---

## 6. Difficultés rencontrées

| Partie | Difficulté | Solution trouvée (ou question restée ouverte) |
|--------|------------|-----------------------------------------------|
| | | |
| | | |
| | | |

---

## 7. Usage de l'IA

L'IA est autorisée. Notez chaque usage significatif.

| Partie | Outil utilisé | Demande formulée (résumé) | Réponse utilisée telle quelle, adaptée ou rejetée ? | Vérification faite (test, lecture, curl) |
|--------|---------------|---------------------------|------------------------------------------------------|-------------------------------------------|
| | | | | |
| | | | | |
| | | | | |

Question : citez une proposition de l'IA que vous avez dû corriger, et expliquez l'erreur.

…

---

## 8. Répartition du travail dans le binôme

| Membre | Parties principalement réalisées | Parties relues ou testées pour l'autre |
|--------|----------------------------------|----------------------------------------|
| | | |
| | | |

---

## 9. Bilan

**Trois notions retenues :**

1. …
2. …
3. …

**Une chose à améliorer dans votre API si vous aviez deux heures de plus :**

…


