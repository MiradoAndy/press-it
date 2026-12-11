# Droits par rôle

| Action | Visiteur | Employé | Gestionnaire | Administrateur |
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

Un compte dont l'adresse e-mail n'est pas vérifiée n'accède qu'à son profil, quel que soit son rôle.

Les droits sont vérifiés côté serveur : `app/Middleware/RoleMiddleware.php` pour les routes
(`app/config/routes/`), et `OrderController` pour la règle « les siens ».
