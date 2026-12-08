# Personas, parcours et maquettes

Les personas sont des hypothèses : ils n'ont pas été validés auprès d'utilisateurs réels.

## Personas

- **Hanta, employée au comptoir.** Reçoit les clients, saisit vite, souvent debout.
- **Rivo, gestionnaire.** Suit le chiffre d'affaires et le linge non retiré, fixe les tarifs.

## Parcours « prendre une commande »

Dépôts → Nouveau dépôt → choisir le client (ou le créer) → ajouter les services et quantités →
saisir l'acompte et la date de retrait → Enregistrer → fiche du dépôt.

## Maquettes (croquis filaires)

```text
ACCUEIL                         CONNEXION
[press-it]   [Connexion][Insc.] [press-it]
Pressing et laverie                ┌ Connexion ──────┐
┌ Catégorie │ Service │ Prix ┐     │ E-mail  [_____] │
└───────────────────────────┘      │ Mot de passe [_]│
                                   │ [Se connecter]  │
                                   └─────────────────┘
LISTE                           DÉTAIL
[menu selon le rôle]            Accueil / Dépôts / N° 12
Dépôts          [Nouveau]       Dépôt n° 12  (Prêt)
[Recherche][Statut][Du][Au]     Client, dates
N° │ Client │ Statut │ Total    Service │ Qté │ Montant
← Précédent  Page 1/4  Suivant→ Total / Acompte / Reste
                                [Statut suivant][Modifier]

FORMULAIRE DE DÉPÔT             TABLEAU DE BORD
Client [▼]                      [Du][Au][Afficher]
Service [▼]  Qté [ ]            [Jour][CA][Attente][Prêt]
[Ajouter une ligne]             ▁▃▅▂▇  chiffre d'affaires
Acompte [ ]  Retrait [date]     par jour
[Enregistrer]
```
