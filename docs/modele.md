# Modèle de données

Script de référence : `press-it/database/schema.sql`. Entités du cahier des charges :
User = `users`, Customer = `customers`, Category = `categories`, Product = `products`,
Order = `orders`, OrderLine = `order_lines`, AuditLog = `audit_logs`.

```mermaid
erDiagram
    users ||--o{ orders : saisit
    customers ||--o{ orders : passe
    categories ||--o{ products : regroupe
    orders ||--|{ order_lines : contient
    products ||--o{ order_lines : concerne
    orders ||--o{ order_status_history : trace
    users ||--o{ order_status_history : change
    users ||--o{ password_resets : demande
    users |o--o{ audit_logs : agit
    users ||--o{ email_verifications : confirme
    users ||--o| user_preferences : regle

    users { int id PK; string name; string email UK; string password_hash; string role; string status; string created_at; string email_verified_at }
    customers { int id PK; string name; string phone; string email; string address; string created_at; string deleted_at }
    categories { int id PK; string name UK; string deleted_at }
    products { int id PK; int category_id FK; string name; int price; int delay_days; int stock; string deleted_at }
    orders { int id PK; int customer_id FK; int user_id FK; string status; int deposit; int total; string pickup_date; string created_at; string deleted_at }
    order_lines { int id PK; int order_id FK; int product_id FK; int quantity; int unit_price }
    order_status_history { int id PK; int order_id FK; int user_id FK; string old_status; string status; string created_at }
    password_resets { int id PK; int user_id FK; string token_hash UK; string expires_at }
    email_verifications { int id PK; int user_id FK; string email; string token_hash UK; string expires_at }
    user_preferences { int user_id PK; string language; int notifications }
    mail_requests { int id PK; string kind; string email; string requested_at }
    login_attempts { int id PK; string email; string ip; string attempted_at }
    audit_logs { int id PK; int user_id FK; string action; string entity; int entity_id; string created_at }
```

## Choix

- Montants en ariary, en entiers : pas d'erreur d'arrondi.
- `unit_price` copié dans la ligne : un changement de tarif ne modifie pas les anciens dépôts.
- `stock` facultatif : un service de pressing n'a pas de stock, mais le suivi demande ce champ.
- `CHECK` sur les prix, quantités, rôles et statuts ; clés étrangères activées (`PRAGMA foreign_keys`).
- Le numéro d'un dépôt est son `id`.

## Suppression et données liées

- Clients, catégories, services et dépôts : suppression logique (`deleted_at`).
- Un client avec un dépôt en cours, ou une catégorie avec des services, ne peut pas être supprimé.
- Un service supprimé disparaît du catalogue mais reste visible dans les anciens dépôts.
- La suppression définitive est refusée tant qu'une autre ligne référence l'élément
  (`ON DELETE RESTRICT`). Les lignes d'un dépôt sont supprimées avec lui (`CASCADE`).

## Restauration depuis la corbeille

- Restaurer un client ne restaure pas ses dépôts : chacun a été supprimé volontairement.
- Un dépôt ne se restaure pas tant que son client est dans la corbeille ; de même pour un service
  et sa catégorie. On ne crée ainsi jamais d'élément visible rattaché à un élément supprimé.

## Statuts

| Application | Clé | Suivi niveau 2 |
|---|---|---|
| Déposé | deposited | draft |
| En traitement | processing | validated |
| Prêt | ready | validated |
| Retiré | collected | delivered |
| Annulé | cancelled | cancelled |
