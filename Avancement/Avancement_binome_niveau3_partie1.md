# Suivi d'avancement du binôme : niveau 3, partie 1 (sécurité du compte et traçabilité)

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

## Prérequis : niveau 2 validé

- [x] Produits, commandes et lignes de commande fonctionnent, avec le total recalculé
- [x] Tri, recherche et filtres fonctionnent côté serveur
- [x] La suppression logique (`deleted_at`) fonctionne
- [x] Le tableau de bord, le profil et les retours à l'utilisateur sont en place
- [x] Le `README` et les scripts `schema.sql` et `seed.sql` sont à jour

**Points du niveau 2 encore fragiles à corriger avant de continuer :** les écrans n'ont pas tous été testés à la main (retour arrière, rafraîchissement, affichage sur téléphone après le nouveau design).

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Mot de passe oublié | Terminé | 11/12/2026 |
| 2 | Vérification de l'adresse e-mail | Terminé | 11/12/2026 |
| 3 | Journal des actions sensibles | Terminé | 11/12/2026 |
| 4 | Historique des changements de statut des commandes | Terminé | 11/12/2026 |
| 5 | Tests de sécurité de la partie 1 | Terminé | 11/12/2026 |
| 6 | Jalon de la partie 1 | Terminé | 11/12/2026 |

---

## Étape 1 : Mot de passe oublié

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Page de demande de réinitialisation | [x] | 08/12/2026 | ETU004356 (avec IA) |
| Jeton aléatoire stocké avec une date d'expiration | [x] | 08/12/2026 | ETU004356 (avec IA) |
| Lien de réinitialisation envoyé (envoi réel ou simulé) | [x] | 08/12/2026 | ETU004356 (avec IA) |
| Page de saisie du nouveau mot de passe | [x] | 08/12/2026 | ETU004356 (avec IA) |
| Jeton à usage unique, invalidé après emploi | [x] | 08/12/2026 | ETU004356 (avec IA) |
| Message identique que le compte existe ou non | [x] | 08/12/2026 | ETU004356 (avec IA) |
| Limite du nombre de demandes par adresse ou par période | [x] | 11/12/2026 | ETU004356 (avec IA) |

**Choix à justifier :**

- Durée de validité du jeton et raison de ce choix : 1 heure. C'est assez pour ouvrir l'e-mail, et un lien oublié dans une boîte mail devient vite inutilisable.
- Jeton stocké en clair ou haché, avec la raison : haché (SHA-256). Une personne qui lit la base ne peut pas reconstituer le lien. SHA-256 suffit car le jeton est long et aléatoire (32 octets), contrairement à un mot de passe.
- Envoi réel d'e-mail ou envoi simulé (fichier de log, outil de test) : simulé, le message est écrit dans `app/log/mails.log`. Aucun serveur SMTP ni mot de passe de messagerie à configurer ; seule la méthode `Mailer::send()` serait à remplacer.

**Explication en 3 lignes : pourquoi le jeton doit expirer et ne servir qu'une fois :**

Le lien permet de changer le mot de passe sans le connaître : c'est une clé du compte.
L'expiration limite le temps pendant lequel un lien intercepté ou oublié reste dangereux.
L'usage unique empêche de le rejouer depuis l'historique du navigateur ou une boîte mail consultée plus tard.

---

## Étape 2 : Vérification de l'adresse e-mail

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Champ de suivi de la vérification (par exemple `email_verified_at`) | [x] | 11/12/2026 | ETU004356 (avec IA) |
| Lien de vérification envoyé à l'inscription | [x] | 11/12/2026 | ETU004356 (avec IA) |
| Renvoi possible du lien | [x] | 11/12/2026 | ETU004356 (avec IA) |
| Accès limité tant que l'adresse n'est pas vérifiée | [x] | 11/12/2026 | ETU004356 (avec IA) |
| Changement d'adresse : nouvelle adresse vérifiée avant remplacement | [x] | 11/12/2026 | ETU004103 (avec IA) |
| Ancienne adresse conservée jusqu'à la confirmation | [x] | 11/12/2026 | ETU004103 (avec IA) |

**Règle retenue pour l'accès avant vérification (fonctions bloquées ou non) et justification :**

Le compte peut se connecter (après validation par l'administrateur), mais n'accède qu'à son profil : il peut y renvoyer le lien, corriger son adresse ou se déconnecter. Toutes les autres pages sont bloquées côté serveur (`VerifiedEmailMiddleware`).
Raison : l'application contient les coordonnées des clients, on ne les ouvre pas à un compte dont l'adresse n'est pas prouvée. Laisser l'accès au profil évite qu'une faute de frappe dans l'adresse bloque le compte pour toujours.

---

## Étape 3 : Journal des actions sensibles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table `AuditLog` ajoutée au schéma | [x] | 08/12/2026 | ETU004356 (avec IA) |
| Connexions échouées enregistrées | [x] | 11/12/2026 | ETU004356 (avec IA) |
| Suppressions (logiques et définitives) enregistrées | [x] | 08/12/2026 | ETU004356 (avec IA) |
| Changements de rôle enregistrés | [x] | 08/12/2026 | ETU004356 (avec IA) |
| Écran `/admin/journal` réservé à l'administrateur | [x] | 11/12/2026 | ETU004103 (avec IA) |
| Liste paginée avec filtre par action, utilisateur et date | [x] | 11/12/2026 | ETU004103 (avec IA) |
| Aucune donnée sensible écrite dans le journal (mots de passe, jetons) | [x] | 11/12/2026 | ETU004356 (avec IA) |

**Liste des actions journalisées et justification de chacune :**

| Action | Raison de la journaliser |
|---|---|
| Connexion, déconnexion | Savoir qui utilisait l'application à un moment donné |
| Connexion échouée | Repérer des essais de mots de passe sur un compte |
| Inscription | Savoir quand un compte est apparu |
| Changement de rôle ou de statut d'un compte | Les droits donnés doivent pouvoir être justifiés |
| Changement et réinitialisation du mot de passe | Repérer une prise de contrôle de compte |
| Demande de changement d'e-mail, adresse vérifiée | L'e-mail est l'identifiant de connexion |
| Modification du profil | Garder la trace des changements d'identité |
| Création et modification (client, dépôt, service, catégorie) | Savoir qui a saisi ou changé une donnée |
| Changement de statut d'un dépôt | Régler un litige avec un client |
| Suppression, restauration, suppression définitive | Retrouver qui a fait disparaître une donnée |

---

## Étape 4 : Historique des changements de statut des commandes

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table d'historique (commande, ancien statut, nouveau statut, utilisateur, date) | [x] | 11/12/2026 | ETU004356 (avec IA) |
| Enregistrement automatique à chaque changement de statut | [x] | 08/12/2026 | ETU004356 (avec IA) |
| Affichage chronologique dans le détail d'une commande | [x] | 08/12/2026 | ETU004356 (avec IA) |
| Transitions de statut autorisées définies et contrôlées côté serveur | [x] | 08/12/2026 | ETU004356 (avec IA) |

**Transitions autorisées (à compléter) :**

| Statut de départ | Statuts possibles ensuite | Rôle autorisé |
|---|---|---|
| Déposé | En traitement | Employé (ses dépôts), gestionnaire, administrateur |
| En traitement | Prêt | Employé (ses dépôts), gestionnaire, administrateur |
| Prêt | Retiré | Employé (ses dépôts), gestionnaire, administrateur |
| Déposé, En traitement, Prêt | Annulé | Gestionnaire, administrateur |
| Retiré, Annulé | aucun (statuts finaux) | — |

---

## Étape 5 : Tests de sécurité de la partie 1

| Test | Résultat attendu | Résultat constaté |
|---|---|---|
| Jeton de réinitialisation expiré | Refusé avec un message clair | Refusé : « Ce lien n'est plus valable » (410) |
| Jeton de réinitialisation déjà utilisé | Refusé | Refusé (410), même message |
| Demande de réinitialisation pour une adresse inconnue | Même message que pour une adresse connue | Message identique |
| Plusieurs demandes rapprochées | Limite appliquée | 4e demande en 15 minutes refusée (429) |
| Accès au journal avec un compte non administrateur | Refus (403) | Refus 403 pour l'employé et le gestionnaire |
| Changement de statut non autorisé par un utilisateur | Refus | Refus 403 (dépôt d'un autre, annulation, saut d'étape) |

**Autres tests réalisés :** accès limité avant vérification de l'e-mail ; ancien lien de vérification refusé après un renvoi ; ancienne adresse utilisable tant que la nouvelle n'est pas confirmée ; blocage après 5 connexions échouées ; aucun mot de passe ni jeton dans le journal. Tous ces tests sont automatisés (`composer test:e2e`, 102 vérifications réussies).

---

## Étape 6 : Jalon de la partie 1

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration, méthode d'envoi des e-mails)
- [x] `schema.sql` et `seed.sql` à jour
- [x] Les trois fonctions (mot de passe oublié, vérification de l'e-mail, journal) présentables en démonstration

**Adresse du dernier commit : https://github.com/MiradoAndy/press-it/commit/6aee1ca**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| 1 | Claude Code | Ajouter la limite de demandes et un message clair pour un lien non valable | Tests automatisés (lien expiré, déjà utilisé, 4e demande) | Page 404 remplacée par un message avec un bouton pour recommencer |
| 2 | Claude Code | Créer la vérification de l'adresse e-mail | Tests automatisés (accès limité, renvoi, changement d'adresse) et analyse PHPStan | Correction d'une erreur signalée par PHPStan sur le nouveau fichier de routes |
| 3 | Claude Code | Compléter le journal : connexions échouées, filtres, `/admin/journal` | Tests automatisés (403, filtres, absence de données sensibles) et capture d'écran | Journal déplacé dans son propre contrôleur |
| 4 | Claude Code | Enregistrer l'ancien statut d'un dépôt | Tests automatisés (affichage « Déposé → En traitement », saut d'étape refusé) | Aucune |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Dans des fichiers de routes générés plus tôt, l'IA avait écrit un commentaire où `\flight\net\Router` était coupé par des caractères invisibles (les `\f` et `\n` avaient été interprétés). L'application fonctionnait, donc rien ne se voyait. On l'a repéré en ajoutant un nouveau fichier de routes : avec le commentaire écrit correctement, PHPStan a signalé une erreur de type que les autres fichiers masquaient. Les commentaires abîmés ont été retirés.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 08/12/2026 | 3 h | Mot de passe oublié, journal et historique des statuts (première version) | Vérification de l'e-mail, filtres, tests | Aucun |
| 11/12/2026 | 3 h | Vérification de l'e-mail, limite des demandes, filtres du journal, ancien statut, tests de sécurité | Rien | Aucun |

---

## Répartition du travail pour la partie 1

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | Mot de passe oublié, vérification de l'e-mail à l'inscription, journal, historique des statuts |
| Membre 2 (ETU 2) | Changement d'adresse e-mail, filtres du journal, tests de sécurité |

---

## Bilan de la partie 1

**Points réussis :** les liens envoyés par e-mail sont hachés, expirent et ne servent qu'une fois ; les droits sont vérifiés côté serveur ; les tests de sécurité sont automatisés.

**Difficultés principales :** changer d'adresse sans perdre l'ancienne avant confirmation ; limiter les demandes sans révéler si un compte existe.

**Notion de sécurité mieux comprise après cette partie, expliquée avec les mots du binôme :** on ne garde pas le jeton tel quel dans la base, seulement son empreinte. Si quelqu'un lit la base, il ne peut pas fabriquer le lien et prendre le compte.

**Points à reprendre avec l'enseignant :** Aucun
