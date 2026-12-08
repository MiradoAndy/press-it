# Suivi d'avancement du binôme

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.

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

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Organisation du binôme | Terminé | 08/12/2026 |
| 2 | Environnement installé | Terminé | 08/12/2026 |
| 3 | Premier « Hello » avec Flight | Terminé | 08/12/2026 |
| 4 | Cahier des charges lu et note de recherche commencée | Terminé | 08/12/2026 |
| 5 | Modèle de données et base SQLite | Terminé | 08/12/2026 |
| 6 | Première entité de bout en bout (clients) | Terminé | 08/12/2026 |
| 7 | Authentification et rôles | Terminé | 08/12/2026 |
| 8 | Maquettes et retours visuels | Terminé | 08/12/2026 |
| 9 | Jalon de fin de séance | Terminé | 08/12/2026 |

---

## Étape 1 : Organisation du binôme

- [x] Contexte et nom du projet choisis
- [x] Dépôt Git partagé créé, les deux membres y ont accès
- [x] `.gitignore` en place (au minimum `vendor/`)
- [x] Règles de travail écrites (branches, messages de commit)

**Répartition du travail pour cette étape :** Dépôt, squelette, .gitignore et README par ETU004356.

**Difficultés rencontrées :** …

---

## Étape 2 : Environnement

- [x] PHP installé (version : 8.2.12)
- [x] Composer installé (version : 2.9.7)
- [x] Extension `pdo_sqlite` présente (vérifiée avec `php -m`)
- [x] Environnement identique ou comparable chez les deux membres

**Difficultés rencontrées et solutions trouvées :** …

---

## Étape 3 : Premier « Hello » avec Flight

- [x] FlightPHP installé
- [x] Une première route répond dans le navigateur
- [x] Choix de départ : ~~minimal~~ / squelette (barrer la mention inutile)
- [x] Le rôle de chaque dossier ou fichier principal est compris

**Explication, en 3 lignes, du chemin parcouru par une requête (navigateur, route, réponse) :**

Le navigateur envoie la requête à `public/index.php`, qui charge la configuration et les services.
Le routeur choisit la route, les middlewares vérifient le jeton CSRF et le rôle, puis appellent le contrôleur.
Le contrôleur lit la base via un repository et renvoie la page produite par une vue Twig.

---

## Étape 4 : Cahier des charges et note de recherche

- [x] Cahier des charges lu par les deux membres
- [x] Rôles et droits de chaque rôle définis (tableau ci-dessous)
- [x] Réponses aux pistes de recherche commencées

**Droits par rôle :**

| Action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|---|---|---|---|
| Voir l'accueil et les tarifs | Oui | Oui | Oui | Oui |
| S'inscrire, se connecter | Oui | — | — | — |
| Consulter clients, services, catégories, dépôts | Non | Oui | Oui | Oui |
| Créer et modifier un client | Non | Oui | Oui | Oui |
| Créer un dépôt | Non | Oui | Oui | Oui |
| Modifier un dépôt, changer son statut | Non | Les siens | Tous | Tous |
| Annuler un dépôt | Non | Non | Oui | Oui |
| Créer et modifier services et catégories | Non | Non | Oui | Oui |
| Supprimer (vers la corbeille), restaurer | Non | Non | Oui | Oui |
| Supprimer définitivement | Non | Non | Non | Oui |
| Tableau de bord | Non | Non | Oui | Oui |
| Gérer les comptes, lire le journal | Non | Non | Non | Oui |
| Modifier son profil et son mot de passe | Non | Oui | Oui | Oui |

**Pistes de recherche traitées :**

| Piste | Réponse en 3 à 5 lignes | Source consultée |
|---|---|---|
| Stockage d'un mot de passe | Empreinte salée et lente (bcrypt, Argon2id), jamais en clair ; `password_hash` dans press-it. | https://cheatsheetseries.owasp.org/cheatsheets/Password_Storage_Cheat_Sheet.html |
| Authentification et autorisation | La première établit qui est la personne, la seconde ce qu'elle peut faire ; vérification côté serveur à chaque requête. | https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html |
| Toutes les autres pistes | Voir `docs/note-recherche.md` (brouillon IA à relire et reformuler). | (sources dans le document) |

---

## Étape 5 : Modèle de données et base SQLite

- [x] Attributs, types, clés et contraintes définis pour chaque entité
- [x] Schéma du modèle dessiné (image ou fichier ajouté au dépôt)
- [x] Fichier `schema.sql` écrit
- [x] Fichier `seed.sql` avec des données de démonstration
- [x] Base SQLite créée à partir des scripts
- [x] Connexion PDO fonctionnelle

**Entités retenues et choix importants (clés, contraintes, suppression logique ou non) :**

users, customers, categories, products, orders, order_lines, order_status_history, password_resets, audit_logs. Montants entiers, prix unitaire copié dans la ligne, suppression logique (`deleted_at`) pour clients, catégories, services et dépôts, clés étrangères en RESTRICT. Détail : `docs/modele.md`.

**Difficultés rencontrées :** …

---

## Étape 6 : Première entité de bout en bout (clients)

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Liste | [x] | 08/12/2026 | ETU004103 (avec IA) |
| Pagination | [x] | 08/12/2026 | ETU004103 (avec IA) |
| Détail | [x] | 08/12/2026 | ETU004103 (avec IA) |
| Page 404 pour un identifiant inexistant | [x] | 08/12/2026 | ETU004103 (avec IA) |
| Formulaire de création avec validation côté serveur | [x] | 08/12/2026 | ETU004103 (avec IA) |
| Modification | [x] | 08/12/2026 | ETU004103 (avec IA) |
| Suppression avec confirmation | [x] | 08/12/2026 | ETU004103 (avec IA) |

**Choix techniques justifiés (organisation du code, gestion des erreurs, validation) :**

Un contrôleur par fonctionnalité, tout le SQL dans des repositories à requêtes préparées, validation côté serveur par une classe `Validator`, pages 403/404/500 sans détail technique.

---

## Étape 7 : Authentification et rôles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Inscription | [x] | 08/12/2026 | ETU004356 (avec IA) |
| Connexion avec mot de passe haché | [x] | 08/12/2026 | ETU004356 (avec IA) |
| Déconnexion | [x] | 08/12/2026 | ETU004356 (avec IA) |
| Protection des pages selon le rôle | [x] | 08/12/2026 | ETU004356 (avec IA) |
| Contrôle des droits sur chaque route | [x] | 08/12/2026 | ETU004356 (avec IA) |

**Test de sécurité réalisé (exemple : changer l'identifiant dans l'adresse) et résultat :**

Test automatisé : un second employé ouvre `/orders/{id}/edit` d'un dépôt qui n'est pas le sien et reçoit 403 ; `/customers/99999` donne 404 ; un POST sans jeton CSRF donne 403.

---

## Étape 8 : Maquettes et retours visuels

- [x] Croquis ou maquettes des écrans principaux ajoutés au dépôt
- [x] Messages de succès et d'erreur présents
- [x] État « liste vide » présent
- [x] Indicateur de chargement ou retour après une action

**Décisions de design prises (couleurs, polices, composants) :** Bleu #1d4ed8, rouge #b91c1c, police système 16 px, trois niveaux de boutons de 44 px (voir `docs/charte.md`).

---

## Étape 9 : Jalon de fin de séance

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` expliquant comment installer et lancer le projet
- [x] Base SQLite créée par script
- [x] Liste des clients affichée depuis la base

**Adresse du dernier commit : https://github.com/MiradoAndy/press-it/commit/f632ba9**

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
| Membre 1 | … |
| Membre 2 | … |

---

## Bilan du binôme

**Points réussis :** …

**Difficultés principales du projet :** …

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Points à reprendre avec l'enseignant :** …
