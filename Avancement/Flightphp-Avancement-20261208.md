# Suivi d'avancement du binôme : niveau 2 

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (user git) | MiradoAndy |
| ETU 1 (numéro étudiant du membre 1) | ETU004356 |
| Membre 2 (user git) | Kanty753 |
| ETU 2 (numéro étudiant du membre 2) | ETU004103 |
| Contexte choisi (gargote, papeterie, autre) | pressing/laverie |
| Nom du projet | press-it |
| Adresse du dépôt Git | https://github.com/MiradoAndy/press-it.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 1 validé

- [x] Inscription, connexion et déconnexion fonctionnent (mot de passe haché)
- [x] Les rôles et la protection des routes fonctionnent
- [x] Les clients : liste, détail, création, modification et suppression avec confirmation
- [x] La base SQLite se recrée à partir de `schema.sql` et `seed.sql`
- [x] Le `README` permet de lancer le projet

**Points du niveau 1 encore fragiles à corriger avant de continuer :** mot de passe oublié sans envoi d'e-mail réel.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Produits et catégories | Terminé | 08/12/2026 |
| 2 | Commandes et lignes de commande | Terminé | 08/12/2026 |
| 3 | Tri, recherche et filtres | Terminé | 08/12/2026 |
| 4 | Formulaires complets | Terminé | 08/12/2026 |
| 5 | Suppression logique et suppression définitive | Terminé | 08/12/2026 |
| 6 | Tableau de bord | Terminé | 08/12/2026 |
| 7 | Profil et paramètres | Terminé | 08/12/2026 |
| 8 | Navigation et retours à l'utilisateur | Terminé | 08/12/2026 |
| 9 | Design finalisé | Terminé | 08/12/2026 |
| 10 | Jalon final et démonstration | Terminé | 08/12/2026 |

---

## Étape 1 : Produits et catégories

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Category` et `Product` ajoutées au schéma | [x] | 08/12/2026 | ETU004356 (avec IA) |
| Liste des produits avec leur catégorie | [x] | 08/12/2026 | ETU004103 (avec IA) |
| Détail d'un produit | [x] | 08/12/2026 | ETU004103 (avec IA) |
| Création et modification d'un produit (prix, stock, catégorie) | [x] | 08/12/2026 | ETU004103 (avec IA) |
| Droits : lecture pour l'utilisateur, écriture pour le gestionnaire | [x] | 08/12/2026 | ETU004103 (avec IA) |

**Choix de modélisation justifiés (clés étrangères, contraintes sur le prix et le stock) :**

`products.category_id` référence `categories` (RESTRICT : pas de service sans catégorie). `CHECK (price >= 0)`. Le stock est facultatif, car un service n'en a pas ; `CHECK (stock >= 0)` s'il est renseigné.

---

## Étape 2 : Commandes et lignes de commande

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Order` et `OrderLine` ajoutées au schéma | [x] | 08/12/2026 | ETU004356 (avec IA) |
| Création d'une commande avec plusieurs lignes | [x] | 08/12/2026 | ETU004356 (avec IA) |
| Prix unitaire copié dans la ligne (`unit_price`) | [x] | 08/12/2026 | ETU004356 (avec IA) |
| Total de la commande recalculé à chaque modification des lignes | [x] | 08/12/2026 | ETU004356 (avec IA) |
| Statuts (draft, validated, delivered, cancelled) et changements de statut | [x] | 08/12/2026 | ETU004356 (avec IA) |
| Liste et détail d'une commande avec le client et les lignes | [x] | 08/12/2026 | ETU004356 (avec IA) |
| Un utilisateur ne modifie que ses propres commandes | [x] | 08/12/2026 | ETU004356 (avec IA) |
| Annulation d'une commande par le gestionnaire | [x] | 08/12/2026 | ETU004356 (avec IA) |

**Explication en 3 lignes : comment le total d'une commande est calculé et pourquoi le prix unitaire est copié :**

À chaque enregistrement, les lignes sont réécrites dans une transaction, puis `total = SUM(quantity * unit_price)` est calculé par la base.
Le prix vient toujours de la base, jamais du formulaire.
Il est copié dans la ligne pour qu'un changement de tarif ne modifie pas les anciens dépôts. (Statuts : draft = Déposé, validated = En traitement/Prêt, delivered = Retiré.)

**Test réalisé pour vérifier la règle des droits (exemple : un utilisateur ouvre la commande d'un autre) et résultat :**

Test automatisé : le second employé peut consulter le dépôt, mais la modification et le changement de statut renvoient 403.

---

## Étape 3 : Tri, recherche et filtres

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tri par colonne sur l'ensemble des données (côté serveur) | [x] | 08/12/2026 | ETU004103 (avec IA) |
| Recherche textuelle avec délai de déclenchement | [x] | 08/12/2026 | ETU004103 (avec IA) |
| Filtres (statut, date, catégorie) | [x] | 08/12/2026 | ETU004356 (avec IA) |
| Paramètres de tri, de recherche et de filtre conservés dans l'adresse | [x] | 08/12/2026 | ETU004103 (avec IA) |
| Message clair quand aucun résultat ne correspond | [x] | 08/12/2026 | ETU004103 (avec IA) |

**Explication en 3 lignes : chemin d'un filtre depuis la page jusqu'à la requête SQL :**

Le formulaire GET place le filtre dans l'adresse (`/orders?status=ready`).
`ListQuery` lit les paramètres et n'accepte que les colonnes de tri déclarées.
`OrderRepository` ajoute une condition `WHERE` préparée, puis `ORDER BY`, `LIMIT` et `OFFSET`.

**Test avec un grand nombre de lignes (nombre utilisé, temps constaté) :** 20 040 dépôts, serveur PHP local : liste 303 ms, recherche + tri 340 ms, page 500 d'un filtre 389 ms, tableau de bord 274 ms (médiane de 3 requêtes).

---

## Étape 4 : Formulaires complets

- [x] Message d'erreur affiché près du champ concerné
- [x] Saisie conservée après une erreur
- [x] Protection contre le double envoi (bouton désactivé ou jeton)
- [x] Validation côté serveur au moins aussi stricte que côté client
- [x] Règles de validation de chaque formulaire listées dans le tableau ci-dessous

| Formulaire | Règles de validation | Message d'erreur affiché |
|---|---|---|
| Inscription | nom ≤ 100, e-mail valide et unique, mot de passe 8 à 72 | « Un compte existe déjà avec cet e-mail. » |
| Client | nom obligatoire, téléphone 7 à 20 chiffres ou espaces, e-mail facultatif valide, adresse ≤ 200 | « Téléphone : chiffres et espaces uniquement (7 à 20). » |
| Catégorie | nom obligatoire, ≤ 60, unique | « Ce nom existe déjà (vérifiez aussi la corbeille). » |
| Service | catégorie existante, prix entier ≥ 0, délai 0 à 60, stock vide ou ≥ 0 | « Choisissez une catégorie. » |
| Dépôt | client existant, au moins une ligne, quantité 1 à 1000, acompte ≤ total, retrait ≥ date du dépôt | « Ajoutez au moins une ligne. » |
| Profil | nom, e-mail unique ; mot de passe actuel pour changer d'e-mail | « Saisissez votre mot de passe pour changer d'e-mail. » |
| Mot de passe | ancien correct, nouveau 8 à 72 | « Ancien mot de passe incorrect. » |

---

## Étape 5 : Suppression logique et suppression définitive

- [x] Champ `deleted_at` présent sur les entités concernées
- [x] La suppression normale remplit `deleted_at` au lieu d'effacer la ligne
- [x] Les listes et les recherches ignorent les lignes supprimées
- [x] Suppression définitive réservée à l'administrateur
- [x] Règle appliquée aux données liées (blocage, cascade ou autre) documentée

**Règle choisie pour les données liées et justification :**

Blocage : un client avec un dépôt en cours et une catégorie avec des services ne se suppriment pas ; la suppression définitive est refusée tant qu'une ligne référence l'élément. Un service supprimé reste visible dans les anciens dépôts, pour garder l'historique exact.

---

## Étape 6 : Tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Commandes du jour | [x] | 08/12/2026 | ETU004356 (avec IA) |
| Chiffre d'affaires | [x] | 08/12/2026 | ETU004356 (avec IA) |
| Commandes en attente | [x] | 08/12/2026 | ETU004356 (avec IA) |
| Choix de la période | [x] | 08/12/2026 | ETU004356 (avec IA) |
| Graphique d'évolution adapté à la donnée | [x] | 08/12/2026 | ETU004103 (avec IA) |
| Totaux identiques à ceux des listes | [x] | 08/12/2026 | ETU004103 (avec IA) |

**Type de graphique choisi et justification :** barres verticales par jour (SVG), adaptées à une évolution avec des jours sans activité ; période limitée à 92 jours.

**Requête SQL principale du tableau de bord (à coller) :**

```sql
SELECT date(created_at) AS day, SUM(total) AS amount
FROM orders
WHERE deleted_at IS NULL AND status <> 'cancelled'
  AND date(created_at) BETWEEN ? AND ?
GROUP BY date(created_at)
ORDER BY day
```

---

## Étape 7 : Profil et paramètres

- [x] Modification du nom et de l'e-mail
- [x] Changement de mot de passe avec saisie de l'ancien
- [x] Aucun champ « rôle » accepté dans une requête de profil
- [x] Test réalisé pour vérifier que le rôle ne peut pas être modifié depuis le profil

**Résultat du test :** un POST sur `/profile` avec `role=admin` laisse le compte « Employé », et `/users` répond toujours 403.

---

## Étape 8 : Navigation et retours à l'utilisateur

- [x] Fil d'Ariane sur les écrans de détail et de formulaire
- [x] Retour arrière et rafraîchissement sans perte de contexte
- [x] Message de succès et d'erreur après chaque action
- [x] Indicateur de chargement ou retour visuel après une action
- [x] État « liste vide » avec consigne
- [x] Aucune trace technique affichée à l'utilisateur
- [x] Messages accompagnés d'un texte ou d'une icône, pas seulement de la couleur

**Écrans testés avec le bouton « retour » du navigateur et le rafraîchissement :** …

---

## Étape 9 : Design finalisé

- [x] Charte d'une page (logo, couleur principale, couleur d'accent, ton des messages)
- [x] Composants cohérents (trois niveaux de boutons au maximum, champs et tableaux homogènes)
- [x] Contraste du texte vérifié avec un outil (valeur mesurée : 14,03:1 pour le texte, 6,70:1 sur le bouton principal, calcul WCAG)
- [x] Affichage correct sur téléphone
- [x] Parcours « prendre une commande » testé auprès d'au moins une personne extérieure au binôme

**Remarques de la personne qui a testé et corrections apportées :**

…

---

## Étape 10 : Jalon final et démonstration

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration)
- [x] `schema.sql` et `seed.sql` à jour
- [x] Maquettes et charte ajoutées au dépôt
- [x] Note de recherche complète, sources incluses

**Scénario de démonstration réalisé sans erreur :**

- [x] S'inscrire, puis se connecter
- [x] Créer un client avec une erreur volontaire dans le formulaire, puis la corriger
- [x] Créer une commande de deux lignes pour ce client
- [x] Filtrer et trier la liste des commandes, puis ouvrir le détail de l'une d'elles
- [x] Tenter une action interdite avec un compte utilisateur et obtenir un refus clair
- [x] Supprimer un élément avec confirmation et vérifier le comportement des données liées
- [x] Consulter le tableau de bord et vérifier la cohérence des totaux avec les listes
- [x] Changer son mot de passe en saisissant l'ancien

**Adresse du dernier commit : https://github.com/MiradoAndy/press-it/commit/f632ba9**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| 1 à 8 | Claude Code | Générer l'application complète (base, code, vues) à partir du cahier des charges et de la liste des tâches, et créer les commits au nom des deux membres | `composer test`, `composer analyse`, scénario automatisé de 69 vérifications, installation depuis un clone vierge | … |
| Rendu | Claude Code | Rédiger README, documentation, note de recherche, liste des tâches et remplir ce suivi | Adresses des sources vérifiées (réponse HTTP 200) ; contenu à relire | … |
| Corrections | Claude Code | Vérifier la conformité aux besoins fondamentaux, puis corriger cinq points (cartes du tableau de bord, lien vers un client supprimé, boutons Annuler et filtres, limite d'essais) | `composer check` : tests, analyse et 77 vérifications de bout en bout | … |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Un commentaire du code généré attribuait au NIST un minimum de 8 caractères pour le mot de passe, alors que la version actuelle (SP 800-63B-4) demande 15 pour un mot de passe seul. Repéré en confrontant la valeur à la source citée.

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

…

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| … | … | … | … | … |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | Base de données, socle, authentification, dépôts, tableau de bord, tests, README (code généré avec IA) |
| Membre 2 (ETU 2) | Données de démonstration, interface, clients, catalogue, profil, corbeille, charte, maquettes (code généré avec IA) |

---

## Bilan du binôme

**Points réussis :** …

**Difficultés principales du projet :** …

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Points à reprendre avec l'enseignant :** …
