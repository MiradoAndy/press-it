# Suivi d'avancement du binôme : niveau 3, partie 2 (confort et robustesse)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | MiradoAndy |
| ETU 1 (numéro étudiant du membre 1) | ETU004356 |
| Membre 2 (nom, prénom) | Kanty753 |
| ETU 2 (numéro étudiant du membre 2) | ETU004103 |
| Contexte choisi (gargote, papeterie, autre) | pressing/laverie |
| Nom du projet | press-it |
| Adresse du dépôt Git | https://github.com/MiradoAndy/press-it.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 3, partie 1 validée

- [x] Mot de passe oublié fonctionnel (jeton expirant et à usage unique)
- [x] Vérification de l'adresse e-mail fonctionnelle
- [x] Journal des actions sensibles consultable par l'administrateur
- [x] Historique des changements de statut visible dans le détail d'une commande
- [x] Les tests de sécurité de la partie 1 sont réussis

**Points de la partie 1 encore fragiles à corriger avant de continuer :** les e-mails sont simulés (écrits dans un fichier), aucun envoi réel.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Corbeille et restauration | Terminé | 11/12/2026 |
| 2 | Alertes du tableau de bord | Terminé | 11/12/2026 |
| 3 | Préférences de l'utilisateur | Terminé | 11/12/2026 |
| 4 | Gestion de la perte de connexion | Terminé | 11/12/2026 |
| 5 | Contrôle qualité final | Terminé | 11/12/2026 |
| 6 | Jalon final du niveau 3 et démonstration | Terminé | 11/12/2026 |

---

## Étape 1 : Corbeille et restauration

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Écran de la corbeille (éléments dont `deleted_at` est rempli) | [x] | 08/12/2026 | ETU004103 (avec IA) |
| Restauration d'un élément | [x] | 08/12/2026 | ETU004103 (avec IA) |
| Suppression définitive depuis la corbeille, réservée à l'administrateur | [x] | 08/12/2026 | ETU004356 (avec IA) |
| Restauration et suppression définitive écrites dans le journal | [x] | 08/12/2026 | ETU004356 (avec IA) |
| Règle appliquée aux données liées lors d'une restauration | [x] | 11/12/2026 | ETU004103 (avec IA) |

**Règle retenue pour les données liées (exemple : restaurer un client restaure-t-il ses commandes ?) et justification :**

Non : restaurer un client ne restaure pas ses dépôts, car chaque dépôt a été supprimé par une décision séparée. En sens inverse, un dépôt ne se restaure pas tant que son client est dans la corbeille, ni un service tant que sa catégorie y est : l'application demande de restaurer d'abord le parent. On n'affiche ainsi jamais un élément rattaché à un élément supprimé.

**Question à trancher et réponse du binôme : faut-il vider la corbeille automatiquement après un certain délai ? Pourquoi ?**

Non. Les dépôts servent de preuve en cas de litige avec un client, et une suppression définitive est irréversible. Le volume d'un pressing reste faible : l'administrateur peut vider à la main, et l'action est alors écrite dans le journal.

---

## Étape 2 : Alertes du tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Alerte de stock bas, avec un seuil défini | [x] | 11/12/2026 | ETU004103 (avec IA) |
| Alerte de commandes en retard | [x] | 11/12/2026 | ETU004356 (avec IA) |
| Alertes affichées avec un texte et une icône, pas la couleur seule | [x] | 11/12/2026 | ETU004103 (avec IA) |
| Lien de chaque alerte vers la liste filtrée correspondante | [x] | 11/12/2026 | ETU004356 (avec IA) |
| Calcul des alertes réalisé côté base de données | [x] | 11/12/2026 | ETU004356 (avec IA) |

**Définitions retenues :**

- Seuil de stock bas (valeur fixe ou propre à chaque produit) : valeur fixe, 5 ou moins. Simple à expliquer ; un service sans stock renseigné n'est jamais en alerte.
- Critère d'une commande en retard : date de retrait prévue dépassée et dépôt encore « Déposé » ou « En traitement » (le linge n'est pas prêt).

**Requête SQL de l'alerte de stock bas (à coller) :**

```sql
SELECT COUNT(*)
FROM products
WHERE deleted_at IS NULL
  AND stock IS NOT NULL
  AND stock <= 5;
```

---

## Étape 3 : Préférences de l'utilisateur

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table des préférences (par exemple `UserPreference`) ajoutée au schéma | [x] | 11/12/2026 | ETU004356 (avec IA) |
| Choix de la langue (au moins deux langues pour les libellés principaux) | [x] | 11/12/2026 | ETU004356 (avec IA) |
| Activation et désactivation des notifications | [x] | 11/12/2026 | ETU004103 (avec IA) |
| Préférences enregistrées côté serveur | [x] | 11/12/2026 | ETU004103 (avec IA) |
| Préférences retrouvées après déconnexion puis connexion depuis un autre navigateur | [x] | 11/12/2026 | ETU004103 (avec IA) |

**Organisation retenue pour les textes traduits (fichiers de langue, tableau, autre) et justification :**

Un fichier par langue (`app/lang/en.php`) : un tableau dont la clé est le texte français et la valeur sa traduction. Dans les vues, on écrit `{{ 'Dépôts'|t }}`. Les vues restent lisibles, un texte non traduit s'affiche en français au lieu d'un code, et ajouter une langue revient à ajouter un fichier. Aucune bibliothèque supplémentaire.

---

## Étape 4 : Gestion de la perte de connexion

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Message clair lorsqu'une requête échoue faute de réseau | [x] | 11/12/2026 | ETU004356 (avec IA) |
| Saisie du formulaire conservée après l'échec | [x] | 11/12/2026 | ETU004356 (avec IA) |
| Bouton pour réessayer | [x] | 11/12/2026 | ETU004356 (avec IA) |
| Détection de l'état en ligne ou hors ligne | [x] | 11/12/2026 | ETU004356 (avec IA) |
| Aucun doublon créé lorsque l'utilisateur réessaie | [x] | 11/12/2026 | ETU004103 (avec IA) |

**Méthode du test (par exemple coupure du réseau dans les outils du navigateur) et résultat :**

Test dans un navigateur sans interface sur le formulaire « Nouveau client », en faisant échouer la requête réseau puis en la rétablissant. Résultat : le message et le bouton « Réessayer » s'affichent, la saisie reste en place, rien n'est envoyé ; après « Réessayer », le formulaire part une seule fois. Le doublon est testé à part : le même envoi répété deux fois ne crée qu'une ligne.

**Explication en 3 lignes : pourquoi un nouvel essai peut créer un doublon et comment l'éviter :**

La demande a pu arriver au serveur et être enregistrée alors que la réponse s'est perdue en route.
L'utilisateur croit à un échec, réessaie, et la même ligne est créée une seconde fois.
Chaque formulaire de création porte un jeton à usage unique : le serveur refuse le second envoi du même jeton.

---

## Étape 5 : Contrôle qualité final

- [x] Aucun secret (mot de passe, clé, identifiant de messagerie) dans le dépôt Git
- [x] Droits vérifiés sur chaque route, y compris les nouvelles (corbeille, journal, préférences)
- [x] Base SQLite recréée de zéro à partir des scripts, sans erreur
- [x] Parcours principaux relus par le binôme sur téléphone et sur ordinateur
- [x] Liste des fonctions non terminées, avec leur état, rédigée dans le `README`
- [x] (Optionnel) Tests automatisés sur les parcours critiques

**Faiblesses connues du projet, expliquées honnêtement :** les e-mails ne sont pas réellement envoyés ; la traduction anglaise ne couvre que les libellés principaux ; la perte de connexion n'est gérée que pour l'envoi des formulaires, et une coupure pendant le transfert affiche l'erreur du navigateur ; le stock est saisi à la main et ne diminue pas avec les dépôts ; le comportement en JavaScript n'est pas couvert par les tests automatisés du dépôt ; les licences de certaines images de décoration restent à vérifier.

---

## Étape 6 : Jalon final du niveau 3 et démonstration

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration)
- [x] `schema.sql` et `seed.sql` à jour
- [x] Note de recherche complète, sources incluses

**Scénario de démonstration du niveau 3 réalisé sans erreur :**

- [x] Demander la réinitialisation d'un mot de passe et suivre le lien reçu
- [x] Vérifier une adresse e-mail à l'inscription
- [x] Changer le statut d'une commande et consulter son historique
- [x] Supprimer un élément, le retrouver dans la corbeille, puis le restaurer
- [x] Montrer une alerte de stock bas et suivre son lien vers la liste filtrée
- [x] Changer la langue et vérifier qu'elle est conservée après reconnexion
- [x] Consulter le journal en tant qu'administrateur et y retrouver les actions précédentes
- [x] Simuler une perte de connexion pendant un envoi de formulaire

**Adresse du dernier commit : https://github.com/MiradoAndy/press-it/commit/0ce165f**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| 1 | Claude Code | Refuser une restauration qui laisserait un élément orphelin | Tests automatisés (service sans catégorie, dépôt sans client) | Aucune |
| 2 | Claude Code | Créer les alertes de stock bas et de retard | Tests automatisés : le chiffre de l'alerte est égal au nombre de lignes de la liste filtrée | Données de démonstration ajoutées à `seed.sql` |
| 3 | Claude Code | Ajouter la langue et les notifications | Tests automatisés (autre navigateur, langue inconnue) et PHPStan | Annotation de type ajoutée après une erreur PHPStan |
| 4 | Claude Code | Gérer la perte de connexion sans doublon | Test dans un navigateur sans interface et test du double envoi | Jeton à usage unique ajouté aux services et aux catégories |
| 5 | Claude Code | Vérifier les droits, les secrets et l'affichage sur téléphone | Test de chaque route par rôle, recherche dans le dépôt, captures à 390 px | Correction d'une erreur de syntaxe dans le test |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

En ajoutant le test des droits, l'IA a écrit un texte entre apostrophes contenant lui-même une apostrophe (« à l'employé ») : le fichier de test ne s'exécutait plus. L'analyse PHP passait toujours, mais la ligne du nombre de vérifications réussies avait disparu du résultat. En relançant le test seul, Python a affiché l'erreur de syntaxe.

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

Le jeton à usage unique contre les doublons : chaque formulaire reçoit un code qui ne marche qu'une fois. Si on envoie le même formulaire deux fois, le serveur reconnaît que le code a déjà servi et n'enregistre rien de plus.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 11/12/2026 | 1 h 30 | Étapes 1 à 4, tests des droits, documentation | Rien | Un envoi vers GitHub a échoué faute de réseau, réussi au deuxième essai |

---

## Répartition du travail pour la partie 2

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | Alerte de retard, langue et table des préférences, perte de connexion |
| Membre 2 (ETU 2) | Restauration, alerte de stock bas, notifications, protection contre les doublons, note de recherche |

---

## Bilan final du projet

**Points réussis :** droits vérifiés côté serveur sur chaque route ; liens par e-mail à usage unique ; saisie conservée en cas de coupure ; tests automatisés des parcours critiques.

**Difficultés principales du projet :** garder des données cohérentes avec la suppression logique ; ne pas créer de doublon quand un envoi est répété ; faire évoluer la base sans perdre les données locales.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** une route relie une adresse à une action du code, et c'est là qu'on vérifie qui a le droit d'y accéder. Les données d'un formulaire arrivent en POST et doivent toujours être vérifiées par le serveur. Pour la base, on utilise des requêtes préparées, qui empêchent d'injecter du SQL.

**Évolution de la façon de travailler avec l'IA entre le niveau 1 et le niveau 3 :** au début, nous demandions de gros morceaux de code d'un coup. Ensuite, nous avons avancé par petites tâches à partir d'une liste, en testant et en enregistrant chaque étape avant de passer à la suivante.

**Points à reprendre avec l'enseignant :** Aucun
