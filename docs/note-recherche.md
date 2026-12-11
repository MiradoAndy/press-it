# Note de recherche

> Brouillon rédigé avec une IA (Claude Code). Chaque réponse doit être relue, vérifiée sur sa
> source et reformulée par le binôme avant le rendu.

## Fonctionnalités

**Comment stocker un mot de passe en sécurité ?**
Jamais en clair : on stocke une empreinte salée produite par un algorithme volontairement lent
(Argon2id, bcrypt). press-it utilise `password_hash` et `password_verify`.
Source : <https://cheatsheetseries.owasp.org/cheatsheets/Password_Storage_Cheat_Sheet.html>

**Session ou jeton : quelle différence ?**
Une session garde l'état sur le serveur ; le navigateur ne détient qu'un identifiant en cookie, facile
à révoquer. Un jeton autoporteur (JWT) contient les données et reste valable jusqu'à expiration.
Pour une application web rendue côté serveur, la session suffit.
Source : <https://cheatsheetseries.owasp.org/cheatsheets/Session_Management_Cheat_Sheet.html>

**Authentification et autorisation : quelle différence ? Où vérifier les droits ?**
L'authentification établit qui est la personne ; l'autorisation décide ce qu'elle peut faire.
Les droits se vérifient sur le serveur, à chaque requête ; masquer un bouton ne protège rien.
Source : <https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html>

**Que désigne une route ? Comment traiter une adresse inexistante ?**
Une route associe une méthode HTTP et un chemin au code qui répond. Si aucune ne correspond,
on renvoie le statut 404 avec une page qui propose de revenir à l'accueil.
Source : <https://docs.flightphp.com/en/v3/learn/routing>

**Pagination côté client ou serveur ? Comment trier et filtrer sans tout charger ?**
Côté serveur dès que les données grossissent : la base applique `WHERE`, `ORDER BY`, `LIMIT` et
`OFFSET`, et seules les lignes affichées sont envoyées. Des index accélèrent ces requêtes.
Source : <https://www.sqlite.org/lang_select.html>

**Qu'est-ce que le problème N+1 ? Comment réagir à un identifiant inexistant ?**
C'est exécuter une requête pour une liste, puis une requête par élément pour ses données liées.
On le remplace par une jointure. Un identifiant inconnu donne une 404.
Sources : <https://docs.flightphp.com/en/v3/awesome-plugins/active-record>,
<https://developer.mozilla.org/en-US/docs/Web/HTTP/Reference/Status/404>

**Où valider les données ? Comment éviter le double envoi ?**
Toujours sur le serveur ; la validation du navigateur n'est qu'un confort. Contre le double envoi :
jeton à usage unique, bouton désactivé et redirection après POST.
Sources : <https://cheatsheetseries.owasp.org/cheatsheets/Input_Validation_Cheat_Sheet.html>,
<https://en.wikipedia.org/wiki/Post/Redirect/Get>

**Suppression logique ou définitive ? Que devient une donnée liée ?**
La suppression logique marque la ligne et permet de la restaurer ; la définitive l'efface.
Les clés étrangères empêchent les références orphelines (`RESTRICT`) ou suppriment en cascade.
Source : <https://www.sqlite.org/foreignkeys.html>

**Quels indicateurs pour un pressing ? Quel graphique pour quelle donnée ?**
Dépôts du jour, chiffre d'affaires, commandes en attente, linge prêt non retiré. Une évolution dans
le temps se lit sur des barres ou une courbe : la longueur se compare mieux que les angles.
Source : <https://www.nngroup.com/articles/dashboards-preattentive/>

**Quelles modifications demandent une vérification supplémentaire ?**
Le mot de passe et l'e-mail, qui servent à se connecter : on redemande le mot de passe actuel.
Source : <https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html>

**Quels états par écran ? Comment présenter une erreur sans détail technique ?**
Normal, vide, chargement, succès, erreur, accès refusé. Le message dit ce qui s'est passé et quoi
faire ; le détail technique va dans les journaux du serveur.
Source : <https://cheatsheetseries.owasp.org/cheatsheets/Error_Handling_Cheat_Sheet.html>

## Design

**Que désignent un persona et un parcours utilisateur ?**
Un persona est un portrait fictif mais réaliste d'un utilisateur type. Un parcours décrit les étapes
qu'il suit pour atteindre un but, avec ses difficultés.
Sources : <https://www.nngroup.com/articles/persona/>, <https://www.nngroup.com/articles/journey-mapping-101/>

**Comment organiser un menu ? Que montre un tri par cartes ?**
Des libellés connus, les entrées fréquentes d'abord, la page courante signalée. Le tri par cartes
montre comment les utilisateurs regroupent et nomment les informations.
Sources : <https://www.nngroup.com/articles/menu-design/>, <https://en.wikipedia.org/wiki/Card_sorting>

**Que contient une charte graphique ?**
Logo, couleurs, typographie, composants et ton des messages ; voir `docs/charte.md`.
Elle sert la cohérence sans surcharger l'écran.
Source : <https://www.nngroup.com/articles/aesthetic-minimalist-design/>

**Grille, espacement, hiérarchie typographique : quelles pratiques ?**
Une grille alignée, des espacements multiples d'une même base (souvent 4 ou 8 points) et peu de
tailles de titres, nettement distinctes.
Source : <https://m3.material.io/foundations/layout/understanding-layout/spacing>

**Quel contraste minimal ? Quelle taille de zone tactile ?**
WCAG AA : 4,5:1 pour le texte courant, 3:1 pour le grand texte. Cible tactile : 24 × 24 px au niveau
AA, 44 × 44 px au niveau AAA (valeur retenue).
Sources : <https://www.w3.org/WAI/WCAG22/Understanding/contrast-minimum.html>,
<https://www.w3.org/WAI/WCAG22/Understanding/target-size-minimum.html>,
<https://www.w3.org/WAI/WCAG22/Understanding/target-size-enhanced.html>

**Que désigne un design system ?**
Un ensemble de composants réutilisables et de règles d'usage partagés par une équipe.
Source : <https://www.nngroup.com/articles/design-systems-101/>

**Quels états dessiner pour un composant ?**
Normal, survol, focus, actif, désactivé, en cours et erreur.
Source : <https://www.nngroup.com/articles/button-states-communicate-interaction/>

**Quels outils de maquette ? Comment tester avec peu d'utilisateurs ?**
Figma, Penpot ou le papier. On donne une tâche réelle à environ 5 personnes, on observe sans aider,
puis on corrige et on recommence.
Sources : <https://help.figma.com/hc/en-us>, <https://penpot.app/>,
<https://www.nngroup.com/articles/why-you-only-need-to-test-with-5-users/>

## Confort et robustesse (niveau 3, partie 2)

**Comment savoir si l'utilisateur a perdu la connexion ?**
Le navigateur indique `navigator.onLine`, mais « en ligne » ne garantit pas que le serveur réponde.
L'application demande donc un petit fichier au serveur avant d'envoyer un formulaire.
Source : <https://developer.mozilla.org/en-US/docs/Web/API/Navigator/onLine>

**Pourquoi un nouvel essai peut-il créer un doublon ?**
La demande a pu arriver au serveur alors que la réponse s'est perdue. Envoyer deux fois une création
n'est pas sans effet : un jeton à usage unique permet au serveur de refuser la seconde.
Source : <https://developer.mozilla.org/en-US/docs/Glossary/Idempotent>

**Comment signaler une alerte ?**
Jamais par la couleur seule : chaque alerte a une icône et un texte.
Source : <https://www.w3.org/WAI/WCAG21/Understanding/use-of-color.html>

**Comment organiser les traductions ?**
Les textes sont séparés du code, dans un fichier par langue, pour ajouter une langue sans toucher aux
écrans. La page déclare sa langue (`<html lang>`).
Source : <https://www.w3.org/International/questions/qa-i18n>

**Que faire des données liées lors d'une restauration ?**
Une base relationnelle impose que ce qui est référencé existe. Avec la suppression logique, la ligne
existe encore : c'est à l'application de refuser la restauration d'un élément dont le parent est supprimé.
Source : <https://www.sqlite.org/foreignkeys.html>

## Choix techniques justifiés

- **FlightPHP (squelette officiel) :** imposé ; micro-framework lisible, structure prête.
- **SQLite :** un seul fichier, aucun serveur à installer.
- **SQL préparé dans des classes « Repository » :** requêtes visibles et protégées des injections.
- **Twig :** échappement automatique du HTML.
- **CSS et JavaScript sans bibliothèque :** peu de code à comprendre ; l'application marche sans JavaScript.
- **Graphique en SVG généré côté serveur :** aucune dépendance.

Valeurs choisies : mot de passe de 8 caractères minimum
(<https://pages.nist.gov/800-63-4/sp800-63b.html> recommande davantage, 15, pour un mot de passe
seul) ; lien de réinitialisation valable 1 heure et à usage unique
(<https://cheatsheetseries.owasp.org/cheatsheets/Forgot_Password_Cheat_Sheet.html>).

## Points ouverts

- Les e-mails sont écrits dans `app/log/mails.log` ; aucun envoi SMTP réel.
- La limite d'essais de connexion (5 en 3 minutes) porte sur le couple e-mail + adresse IP :
  elle ne freine pas une attaque répartie sur plusieurs adresses ou plusieurs comptes.
- Longueur minimale du mot de passe inférieure à la recommandation NIST actuelle.
- Statuts et stock : choix à confirmer avec l'enseignant.
