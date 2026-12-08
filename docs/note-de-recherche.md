# Note de recherche - projet Saxia

Ce document répond aux pistes du cahier des charges en 3 à 5 lignes et justifie les choix techniques de l'application Saxia.

## 1. Authentification

### Stockage sécurisé des mots de passe

Les mots de passe seront hachés avec `password_hash()` et vérifiés avec `password_verify()` de PHP, sans les enregistrer en clair. PHP utilise automatiquement un algorithme adapté et ajoute un sel unique à chaque mot de passe. La vérification d'un mot de passe doit rester uniforme pour limiter les révélations liées au temps de réponse. L'administrateur pourra réinitialiser un compte, mais aucune valeur chiffrée réversible ne sera conservée. [Source : PHP Manual - Password Hashing](https://www.php.net/manual/fr/features.passwords.php)

### Session ou jeton

Saxia utilisera une session côté serveur pour l'interface PHP. Après connexion, PHP conserve un identifiant de session dans un cookie et les données importantes restent côté serveur. Un jeton JWT serait plus adapté à une API indépendante ou à un usage mobile, mais ajoute une complexité inutile à ce projet. Le cookie sera défini en HTTP-only, avec `Secure` en production et `SameSite=Lax` ou plus strict si possible. [Source : OWASP Session Management Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Session_Management_Cheat_Sheet.html)

### Authentification et autorisation

L'authentification vérifie l'identité de la personne à partir de ses identifiants. L'autorisation vérifie ensuite les actions qu'elle peut effectuer selon son rôle. Pour Saxia, les contrôles seront appliqués côté serveur sur chaque route sensible, indépendamment de l'affichage des boutons. Le frontend pourra masquer les options inutiles, mais cette mesure ne constitue pas une protection. [Source : OWASP Authorization Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html)

## 2. Rôles et droits

| Action | Visiteur | Cliente | Vendeuse | Admin |
|---|---|---|---|---|
| Voir la vitrine et le catalogue | Oui | Oui | Oui | Oui |
| S'inscrire ou se connecter | Oui | Oui | Oui | Oui |
| Modifier son profil | Non | Oui | Oui | Oui |
| Voir ses propres commandes | Non | Oui | Oui | Oui |
| Passer une commande | Non | Oui | Oui | Oui |
| Voir toutes les clientes | Non | Non | Oui | Oui |
| Gérer les commandes | Non | Non | Oui | Oui |
| Gérer les sacs, catégories et stocks | Non | Non | Oui | Oui |
| Voir le tableau de bord | Non | Non | Oui | Oui |
| Gérer les comptes et les droits | Non | Non | Non | Oui |

Chaque cliente ne pourra consulter que ses propres données. Une vendeuse pourra créer une cliente sans compte lorsque la commande provient de WhatsApp ou Facebook. Ces droits devront être vérifiés à chaque accès aux données concernées.

## 3. Navigation

### Route

Une route associe une méthode HTTP et une adresse à une fonction du contrôleur. Par exemple, `/clients/123` identifie une demande de lecture de la cliente 123. FlightPHP permet de centraliser ces correspondances dans `app/routes.php`, avec des paramètres dans l'adresse. Cette organisation rend les écrans accessibles par une adresse stable et facilite les contrôles d'autorisation. [Source : Documentation FlightPHP - Routing](https://docs.flightphp.com/learn/routing)

### Adresse inexistante

Pour une adresse inconnue, l'application affichera une page 404 conviviale sans détails techniques. Pour un identifiant valide dans la route mais inexistant en base, elle affichera également un message clair et éventuellement un lien vers la liste. Une information interdite ne doit pas être révélée : l'application renverra une page 403 ou une page générique selon les besoins. [Source : MDN - HTTP 404](https://developer.mozilla.org/fr/docs/Web/HTTP/Reference/Status/404)

## 4. Listes

### Pagination

La pagination sera réalisée côté serveur afin de limiter les données transférées vers le navigateur. Une requête SQLite utilisera `LIMIT` et `OFFSET`, avec un nombre de résultats fixé par page. Cette solution convient à une petite application mais restera prévisible même si le nombre de données augmente. Le nombre exact d'éléments par page sera confirmé après test. [Source : SQLite - LIMIT/OFFSET](https://www.sqlite.org/lang_select.html)

### Tri, recherche et filtres

Le tri, la recherche et les filtres seront exécutés côté serveur avant l'appel à la pagination. Les saisies seront envoyées comme paramètres liés avec PDO afin d'éviter les injections SQL. Les colonnes triables seront définies dans une liste autorisée pour empêcher l'utilisation de noms de colonnes provenant directement de l'utilisateur. [Source : PHP Manual - PDO Prepared Statements](https://www.php.net/manual/fr/pdo.prepared-statements.php)

## 5. Détails et relations

### Problème N+1

Le problème N+1 apparaît lorsqu'une requête principale charge plusieurs lignes, puis lorsqu'une nouvelle requête est envoyée pour chaque relation. Saxia évitera ce problème en utilisant des jointures ou en chargeant les données liées avec un nombre limité de requêtes. Par exemple, une liste de commandes pourra récupérer son client avec une jointure ou une seconde requête regroupée. [Source : Microsoft Learn - Entity Framework performance](https://learn.microsoft.com/fr-fr/ef/core/performance/efficient-querying)

### Identifiant inexistant

Avant d'afficher une fiche ou de modifier une donnée, l'application chargera l'identifiant demandé. Si aucune ligne n'est trouvée, elle renverra une réponse 404 claire. Elle vérifiera aussi que l'utilisateur a le droit d'accéder à cette donnée. Pour une commande appartenant à une autre cliente, la réponse ne devra pas confirmer l'existence de cette commande.

## 6. Formulaires

### Emplacement de la validation

La validation sera réalisée côté serveur pour chaque création ou modification. Les validations du navigateur amélioreront le confort, mais ne suffiront jamais comme protection. Les règles contrôleront notamment les champs obligatoires, les formats, les longueurs et les valeurs autorisées. Les erreurs seront associées aux champs concernés et resteront compréhensibles pour l'utilisateur. [Source : OWASP Input Validation Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Input_Validation_Cheat_Sheet.html)

### Double envoi

Après soumission réussie, le serveur effectuera une redirection vers une autre URL afin d'empêcher un nouvel envoi avec le rafraîchissement du navigateur. Les opérations sensibles pourront utiliser un jeton unique conservé dans la session. Le bouton sera aussi désactivé brièvement après validation, mais cette mesure reste secondaire.

## 7. Suppression

Une suppression logique sera privilégiée pour les données métier liées à une commande ou à un historique. Une donnée marquée supprimée restera consultable pour les besoins administratifs selon les règles définies. Les données personnelles ou les comptes peuvent nécessiter une suppression définitive ou une procédure spéciale pour préserver l'intégrité des commandes. Avant toute suppression, une fenêtre demandera confirmation.

Pour une commande, la suppression logique sera à privilégier afin de conserver les lignes de commande et les traces de paiement. Pour une cliente liée à plusieurs commandes, la suppression définitive sera bloquée ou remplacée par une désactivation. Le choix final sera documenté dans le modèle de données.

Lorsqu'une commande est créée, son prix est copié dans chaque ligne et la quantité est réservée immédiatement sur le stock. Si la vendeuse annule une commande non livrée, les quantités sont restituées dans une transaction. Une commande livrée ou annulée est considérée comme terminale afin d'éviter une restitution de stock en double.

## 8. Tableau de bord

Les indicateurs seront adaptés à l'activité réelle : nombre de clientes, nombre de sacs actifs, nombre de sacs en stock bas, paiements enregistrés et commandes en attente. Les valeurs chiffrées sont calculées depuis la base SQLite et non saisies en dur. Un graphique SVG en barres représente les montants des commandes par mois ; les commandes annulées sont exclues des montants affichés.

## 9. Profil

La modification du nom, de l'adresse ou du téléphone pourra être faite après confirmation du mot de passe courant. La modification de l'adresse e-mail ou du mot de passe devra exiger une vérification supplémentaire, telle que le mot de passe actuel ou une procédure par e-mail. En niveau avancé, la réinitialisation par e-mail devra utiliser un lien unique à durée limitée et à usage unique.

## 10. Retour utilisateur

Chaque écran devra prévoir les états normal, chargement, succès, erreur, liste vide et accès interdit. Les messages annonceront uniquement l'action nécessaire, par exemple « Cliente ajoutée avec succès » ou « Impossible d'enregistrer cette cliente ». Ils ne montreront pas de trace SQL, de chemin serveur ou de détails techniques.

Les zones de chargement devront être discrètes et ne pas bloquer inutilement les informations déjà affichées. Une liste vide précisera l'état, par exemple « Aucune cliente trouvée », avec une action pour créer une cliente ou réinitialiser les filtres.

## 11. Compréhension de l'utilisateur

Une persona décrit un utilisateur représentatif, ses objectifs, ses contraintes et son contexte d'utilisation. Saxia aura au moins une persona vendeuse et une persona cliente. Le parcours utilisateur représente les étapes suivies pour réaliser une tâche, du premier besoin jusqu'au résultat. Les parcours permettront de prioriser les écrans de gestion, les actions principales et les messages utiles. [Source : Nielsen Norman Group - Personas](https://www.nngroup.com/articles/persona/)

## 12. Structure de l'information

Le menu sera organisé par domaine : Tableau de bord, Clientes, Sacs, Catégories, Commandes et Compte. Les éléments réservés à certains rôles seront masqués ou désactivés selon les droits, mais les droits seront également contrôlés côté serveur. Une liste en cartes pourra être utilisée pour le catalogue public, tandis qu'une table compacte sera préférable pour les données administratives nombreuses.

## 13. Charte graphique

La charte graphique conservera le bordeaux `#7A003C` comme couleur principale, inspirée du logo Saxia. Le rose clair sera réservé aux accents, tandis que les fonds resteront majoritairement blancs ou blanc rosé `#FFF9FC`. Les couleurs vertes, rouges et orange seront réservées aux états de succès, d'erreur et d'avertissement.

Les composants devront utiliser une typographie lisible pour les interfaces. Les titres peuvent conserver une police avec empattement élégante, mais les textes administratifs devront rester lisibles dans une police sans empattement. Les espacements et tailles finales seront documentés après validation des maquettes.

## 14. Mise en forme

L'interface utilisera une grille régulière, des espacements cohérents, des cartes et une hiérarchie typographique claire. Une échelle simple pourra suivre des valeurs multiples de 4 px, par exemple 4, 8, 16, 24, 32 et 48 px. La taille exacte sera vérifiée sur les écrans finaux et justifiée dans la documentation. [Source : Material Design - Spacing methods](https://m3.material.io/foundations/layout/understanding-layout/spacing)

## 15. Couleurs et accessibilité

Les textes normaux devront atteindre un contraste minimal de 4,5:1 sur leur arrière-plan. Les textes grands devront atteindre au moins 3:1 selon WCAG. Les couleurs ne devront jamais être la seule indication d'un état : chaque état devra comporter une icône ou une étiquette. Les boutons auront une zone minimale de 44 × 44 px autant que possible. [Source : W3C WCAG 2.2 - Contrast Minimum](https://www.w3.org/TR/WCAG22/#contrast-minimum)

Les valeurs finales de contraste devront être calculées pour chaque combinaison utilisée dans les maquettes. Aucun blanc sur rose très clair ne sera conservé si le calcul ne respecte pas les seuils.

## 16. Design system

Un design system rassemble les couleurs, la typographie, les espacements, les composants et leurs règles d'utilisation. Pour Saxia, il sera représenté par une charte graphique simple et par des composants communs : boutons, champs, tableaux, cartes, alertes, modales et indicateurs.

Cette bibliothèque interne évitera les styles différents d'un écran à l'autre. Chaque composant devra avoir au moins un état normal, survol, focus, désactivé, chargement, succès ou erreur selon son usage.

## 17. Maquettes

Les maquettes seront réalisées dans Figma, outil permettant de créer des écrans interactifs et de les partager avec le binôme. Les écrans essentiels seront la connexion, l'inscription, le tableau de bord, les listes, les détails, les formulaires, la confirmation de suppression, la 404 et les erreurs d'autorisation.

Les maquettes devront inclure les états vide, chargement, succès et erreur. Elles seront mises dans `docs/maquettes/` au format PDF, PNG ou lien HTML partagé. [Source : Figma - Presentations and prototypes](https://help.figma.com/hc/fr/articles/360040314193)

## 18. Test utilisateur

Le test pourra être réalisé avec les deux membres du binôme et deux personnes extérieures simples. Chaque participant recevra une tâche précise, par exemple « trouver une commande » ou « ajouter une cliente », sans explication détaillée. L'observateur devra noter les difficultés, les hésitations et les actions incorrectes.

Entre trois et cinq utilisateurs permettent souvent d'identifier plusieurs problèmes importants avec peu de moyens. Les résultats devront être résumés avec les changements apportés aux maquettes. [Source : Nielsen Norman Group - How to Conduct a Heuristic Evaluation](https://www.nngroup.com/articles/how-to-conduct-a-heuristic-evaluation/)

## 19. Choix technologiques

PHP 8.2 a été retenu car il est la technologie imposée par le contexte du TP et fournit les fonctions modernes pour les mots de passe, les sessions et PDO. FlightPHP a été retenu pour sa légèreté, ses routes simples et sa courbe d'apprentissage adaptée à ce projet. SQLite a été retenu pour sa base dans un seul fichier et son absence de serveur séparé, mais il peut être moins adapté à une forte concurrence.

Le projet doit conserver Composer pour gérer FlightPHP et ses dépendances. Cette solution facilite l'installation avec `composer install` et évite de télécharger le framework directement dans les fichiers du projet.

### Réinitialisation de mot de passe et journal d'audit

La réinitialisation est réalisable avec un serveur SMTP configuré par variables d'environnement. La base ne conserve que l'empreinte SHA-256 du jeton aléatoire ; le lien expire après une heure et ne peut être utilisé qu'une fois. L'envoi utilise PHPMailer, TLS/SSL et une configuration séparée des sources.

Le journal `audit_logs` enregistre l'acteur, son rôle, le type d'action, l'entité concernée et des détails non sensibles. Son écran est réservé au rôle Admin. Les mots de passe, les jetons et les secrets SMTP ne sont jamais journalisés. Corbeille et historique détaillé ne sont pas inclus dans le périmètre retenu.

## 20. Points encore ouverts

- les noms du binôme et les numéros ETU ;
- le choix définitif de l'hébergement ;
- le nombre d'éléments affichés par page ;
- le modèle exact des statuts de commande ;
- la validation des paiements hors ligne ;
- le choix entre suppression logique et définitive pour chaque entité ;
- la mise en œuvre complète ou optionnelle du mot de passe oublié ;
- les indicateurs exacts du tableau de bord ;
- les valeurs finales de typographie et d'espacement ;
- l'hébergement des e-mails éventuels ;
- les données personnelles conservées après suppression.
