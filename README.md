# press-it

Application de gestion de pressing / laverie, développée avec [FlightPHP](https://docs.flightphp.com) et SQLite.

| Membre | Numéro étudiant |
|---|---|
| MiradoAndy | ETU004356 |
| Kanty753 | ETU004103 |

## 1. Prérequis

- PHP 8.2 ou plus (testé avec 8.2.12, XAMPP)
- Composer 2
- Git
- Extension `pdo_sqlite` : `php -m` doit l'afficher. Sinon, l'activer dans `php.ini` (`extension=pdo_sqlite`).

## 2. Installation (une seule fois)

```bash
git clone https://github.com/MiradoAndy/press-it.git
cd press-it/press-it
composer install
cp app/config/config_sample.php app/config/config.php
cp .env.example .env
composer db
```

Le code de l'application est dans le sous-dossier `press-it/` du dépôt. **Toutes les commandes `composer` et `php` se lancent depuis ce sous-dossier.**

`config.php`, `.env`, `database.sqlite` et `vendor/` ne sont pas dans Git : chacun a les siens.

## 3. Lancer le projet

```bash
composer start
```

- Accueil : <http://localhost:8000>

### Comptes de démonstration

Mot de passe commun : `Pressing2026!`

| E-mail | Rôle |
|---|---|
| `admin@press-it.test` | Administrateur |
| `gestionnaire@press-it.test` | Gestionnaire |
| `employe@press-it.test` | Employé |
| `employe2@press-it.test` | Employé |
| `attente@press-it.test` | En attente de validation |

Les comptes de démonstration ont déjà une adresse vérifiée.

### E-mails (envoi simulé)

Aucun e-mail réel n'est envoyé : chaque message est écrit dans `press-it/app/log/mails.log`.
Copiez le lien qui s'y trouve dans le navigateur.

| E-mail | Quand | Lien valable |
|---|---|---|
| Confirmation de l'adresse | À l'inscription, et pour changer d'adresse dans le profil | 24 heures |
| Nouveau mot de passe | « Mot de passe oublié ? » | 1 heure |

Chaque lien ne sert qu'une fois. Une même adresse peut recevoir 3 e-mails de chaque sorte par 15 minutes.
Tant que son adresse n'est pas vérifiée, un compte n'accède qu'à son profil.

### Préférences et alertes

- La langue (français ou anglais) et l'affichage des alertes se règlent dans « Mon profil ».
- Le tableau de bord signale les services en stock bas (5 ou moins) et les dépôts en retard
  (date de retrait dépassée, linge pas encore prêt).

### API REST

Les dépôts sont aussi disponibles en JSON : `/api/v1/orders` (dépréciée, retrait le 30 juin 2027) et
`/api/v2/orders`. L'API utilise la session de connexion et les mêmes règles que les pages.
Routes, exemples `curl`, différences entre les versions et migration : [docs/API.md](docs/API.md).
`GET /api` liste les versions.

`Ctrl + C` arrête le serveur.

## 4. Après chaque `git pull`

```bash
composer install     # si composer.lock a changé
composer db          # si schema.sql ou seed.sql a changé (efface les données locales)
```

Si `config_sample.php` ou `.env.example` a changé, reporter les nouveautés dans votre `config.php` ou `.env`
(en particulier `timezone` et `public_url`).

## 5. Organisation du code (dans `press-it/`)

| Emplacement | Contenu |
|---|---|
| `app/config/routes/` | Un fichier de routes par fonctionnalité, avec les droits |
| `app/Controller/` | Reçoit la requête, valide, choisit la vue |
| `app/Api/` | API JSON : contrôleur commun, présentateurs `V1` et `V2`, réponses |
| `app/Repository/` | Tout le SQL |
| `app/Domain/` | Règles métier (rôles, statuts) |
| `app/Support/` | Validation, session, CSRF, listes |
| `app/Middleware/` | Droits, CSRF, en-têtes de sécurité |
| `app/views/` | Vues Twig |
| `public/assets/` | CSS et JavaScript |
| `database/` | `schema.sql` et `seed.sql` |
| `tests/` | Tests PHPUnit |

Chemin d'une requête : navigateur → `public/index.php` → route et droits → contrôleur → repository → vue.

Pour ajouter une fonctionnalité : une classe dans `Repository/`, un contrôleur, ses vues, un fichier dans
`config/routes/`. Avant de commiter : `composer check`.

### Tests

| Commande (dans `press-it/`) | Vérifie |
|---|---|
| `composer test` | Règles métier et socle (PHPUnit) |
| `composer analyse` | Types et erreurs de code (PHPStan) |
| `composer test:e2e` | Application complète sur une base temporaire (Python 3 requis) |
| `composer check` | Les trois à la suite (l'API est vérifiée par `test:e2e`) |
| `bash tests/v1.sh` et `bash tests/v2.sh` | Réponses de l'API comparées aux références de `tests/reference/` (serveur jetable, `--save` pour réenregistrer) |

GitHub Actions exécute `composer check` à chaque push et pull request.

Documents : [droits](docs/droits.md), [modèle de données](docs/modele.md), [charte](docs/charte.md),
[maquettes](docs/maquettes.md), [note de recherche](docs/note-recherche.md).

## 6. L'application à construire

Le détail est dans `Cahier_des_charges_application.pdf` (à lire par les deux).

| Rôle | Droits |
|---|---|
| Visiteur (non connecté) | Voir la page d'accueil et les tarifs |
| Employé | Enregistrer les clients et les dépôts, changer les statuts |
| Gestionnaire | Droits de l'employé, produits, tableau de bord, suppressions |
| Administrateur | Comptes, droits, journal des actions (`/admin/journal`) |

Fonctionnalités : authentification, autorisation, navigation, liste, détail, formulaire, suppression, tableau de bord, profil et paramètres, retour utilisateur.

## Ce qui n'est pas terminé

| Fonction | État |
|---|---|
| Envoi réel d'e-mails | Non fait : les messages sont écrits dans `app/log/mails.log`. Seule `Mailer::send()` est à remplacer. |
| Anglais | Partiel : menu, titres, tableaux et tableau de bord. Les formulaires de saisie, les messages et les erreurs restent en français. |
| Perte de connexion | Couvre l'envoi des formulaires. Les liens et les filtres affichent l'erreur habituelle du navigateur ; il n'y a pas de saisie hors ligne. |
| Notifications | Limitées aux alertes du tableau de bord : ni e-mail ni notification du navigateur. |
| Stock | Saisi à la main : un dépôt ne le diminue pas. Le seuil d'alerte (5) est le même pour tous. |
| Corbeille | Jamais vidée automatiquement. |

## 7. Travailler à deux

Règles proposées, à valider ensemble :

- Ne pas travailler directement sur `main` : une branche par tâche (`feature/clients-liste`).
- Des messages de commit courts et clairs (`Ajout de la liste des clients`).
- Fusionner dans `main` par une pull request relue par l'autre.
- Ne jamais commiter de mot de passe ni le fichier `.env`.

```bash
git switch main
git pull
git switch -c feature/ma-tache
# ... travail ...
composer test
git add <fichiers>
git commit -m "Description du changement"
git push -u origin feature/ma-tache
```

## 8. Suivi à rendre

Les fichiers de suivi sont dans `Avancement/`. La liste des tâches restantes est dans `todo.todo`.
