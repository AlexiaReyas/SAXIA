# Note de recherche - projet Saxia

Ce document répond aux pistes du cahier des charges en 3 à 5 lignes et justifie les choix techniques de l'application Saxia.

## 1. Authentification

### Stockage sécurisé des mots de passe

Les mots de passe seront hachés avec `password_hash()` et vérifiés avec `password_verify()` de PHP, sans les enregistrer en clair. PHP utilise automatiquement un algorithme adapté et ajoute un sel unique à chaque mot de passe. La vérification d'un mot de passe doit rester uniforme pour limiter les révélations liées au temps de réponse. L'administrateur pourra réinitialiser un compte, mais aucune valeur chiffrée réversible ne sera conservée. [Source : PHP Manual - Password Hashing](https://www.php.net/manual/fr/features.passwords.php)

### Session ou jeton

Saxia utilise une session côté serveur pour l'interface PHP. Le cookie est HTTP-only, SameSite=Lax et Secure sur HTTPS. La session expire après **30 minutes d'inactivité** ou **8 heures au total**; la première durée est un choix de projet qui équilibre confort et protection, la seconde correspond à la limite supérieure de l'exemple OWASP pour une journée de travail. Ces limites sont appliquées côté serveur et devront être réévaluées à l'hébergement. [Sources : OWASP Session Management Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Session_Management_Cheat_Sheet.html), [OWASP WSTG - Session Timeout](https://github.com/OWASP/wstg/blob/master/document/10-Session_Management/07-Session_Timeout.md)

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

Correspondance avec les rôles génériques du cahier : Visiteur → Visiteur, Utilisateur → Cliente, Gestionnaire → Vendeuse, Administrateur → Admin. La Vendeuse regroupe les tâches commerciales de saisie et de suivi; l'Admin garde les fonctions d'administration. Chaque cliente ne consulte que ses commandes. La vendeuse peut créer une cliente sans compte et passer une commande reçue par Facebook ou WhatsApp. Ces droits sont vérifiés côté serveur sur les routes.

## 3. Navigation

### Route

Une route associe une méthode HTTP et une adresse à une fonction du contrôleur. FlightPHP centralise les correspondances dans `app/routes.php`; les écrans utilisent des adresses distinctes, par exemple `/customers`, `/customers/123`, `/orders` et `/orders/123`. Les adresses de l'application sont en anglais, mais suivent le même principe que `/clients` et `/commandes/12` dans le cahier. Chaque route protégée vérifie le rôle et la propriété de la commande côté serveur. [Source : Documentation FlightPHP - Routing](https://docs.flightphp.com/learn/routing)

### Adresse inexistante

Pour une adresse inconnue, l'application affichera une page 404 conviviale sans détails techniques. Pour un identifiant valide dans la route mais inexistant en base, elle affichera également un message clair et éventuellement un lien vers la liste. Une information interdite ne doit pas être révélée : l'application renverra une page 403 ou une page générique selon les besoins. [Source : MDN - HTTP 404](https://developer.mozilla.org/fr/docs/Web/HTTP/Reference/Status/404)

## 4. Listes

### Pagination

La pagination est réalisée côté serveur avec SQLite `LIMIT` et `OFFSET`: 10 résultats sur les listes de gestion et 12 produits dans le catalogue public. Ces tailles sont des choix d'interface adaptés à une boutique de petite taille, pas des seuils normatifs; elles seront ajustées après essais. Les tris utilisent des valeurs autorisées définies dans le code. [Source : SQLite - LIMIT/OFFSET](https://www.sqlite.org/lang_select.html)

### Tri, recherche et filtres

Le tri, la recherche et les filtres seront exécutés côté serveur avant l'appel à la pagination. Les saisies seront envoyées comme paramètres liés avec PDO afin d'éviter les injections SQL. Les colonnes triables seront définies dans une liste autorisée pour empêcher l'utilisation de noms de colonnes provenant directement de l'utilisateur. [Source : PHP Manual - PDO Prepared Statements](https://www.php.net/manual/fr/pdo.prepared-statements.php)

## 5. Détails et relations

### Problème N+1

Le problème N+1 apparaît lorsqu'une requête principale charge plusieurs lignes, puis lorsqu'une nouvelle requête est envoyée pour chaque relation. La fiche cliente charge ses commandes par un `LEFT JOIN`; la fiche commande charge sa cliente et ses lignes via des jointures sur les produits. Les listes de commandes joignent également les clientes. [Source : Microsoft Learn - Efficient Querying](https://learn.microsoft.com/fr-fr/ef/core/performance/efficient-querying)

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

Lors de la validation du panier, le prix courant est copié dans chaque ligne et la quantité est réservée dans une transaction. L'annulation d'une commande restitue le stock dans une transaction; les statuts livré et annulé sont terminaux pour éviter les restitutions en double. Une expiration automatique des commandes non payées n'est pas implémentée : la vendeuse peut les annuler manuellement. Le paiement Mobile Money est une simulation sans appel à un opérateur; la préparation et la livraison sont refusées côté serveur tant qu'un paiement n'a pas déjà été confirmé dans une requête précédente.

## 8. Tableau de bord

Les indicateurs seront adaptés à l'activité réelle : nombre de clientes, nombre de sacs actifs, nombre de sacs en stock bas, paiements enregistrés et commandes en attente. Les valeurs chiffrées sont calculées depuis la base SQLite et non saisies en dur. Un graphique SVG en barres représente les montants des commandes par mois ; les commandes annulées sont exclues des montants affichés.

## 9. Profil

La modification du profil, y compris du nom, de l'adresse, du téléphone et de l'e-mail, exige le mot de passe courant et une validation serveur. Le changement de mot de passe exige également l'ancien mot de passe. La réinitialisation par e-mail est implémentée au niveau avancé avec un jeton à usage unique qui expire après **1 heure**; l'envoi nécessite un serveur SMTP configuré. [Source : OWASP Forgot Password Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Forgot_Password_Cheat_Sheet.html)

## 10. Retour utilisateur

Chaque écran devra prévoir les états normal, chargement, succès, erreur, liste vide et accès interdit. Les messages annonceront uniquement l'action nécessaire, par exemple « Cliente ajoutée avec succès » ou « Impossible d'enregistrer cette cliente ». Ils ne montreront pas de trace SQL, de chemin serveur ou de détails techniques.

Les zones de chargement devront être discrètes et ne pas bloquer inutilement les informations déjà affichées. Une liste vide précisera l'état, par exemple « Aucune cliente trouvée », avec une action pour créer une cliente ou réinitialiser les filtres.

## 11. Compréhension de l'utilisateur

Une persona décrit un utilisateur représentatif, ses objectifs, ses contraintes et son contexte d'utilisation. Saxia aura au moins une persona vendeuse et une persona cliente. Le parcours utilisateur représente les étapes suivies pour réaliser une tâche, du premier besoin jusqu'au résultat. Les parcours permettront de prioriser les écrans de gestion, les actions principales et les messages utiles. [Source : Nielsen Norman Group - Personas](https://www.nngroup.com/articles/persona/)

## 12. Structure de l'information

Le menu sera organisé par domaine : Tableau de bord, Clientes, Sacs, Catégories, Commandes et Compte. Les éléments réservés à certains rôles seront masqués ou désactivés selon les droits, mais les droits seront également contrôlés côté serveur. Une liste en cartes pourra être utilisée pour le catalogue public, tandis qu'une table compacte sera préférable pour les données administratives nombreuses.

## 13. Charte graphique

L'interface reprend le modèle fourni : bordeaux `#600031`, rose poudré `#DFCBD6`, fond crème `#FBF3F6`, mauve `#B0708E` et champagne `#C9A27E` réservé aux détails décoratifs. Les titres utilisent Cormorant Garamond et l'interface Raleway, avec des polices de secours locales. Le mauve et le champagne ne servent pas au texte courant sur fond clair lorsque leur contraste est insuffisant.

Les composants devront utiliser une typographie lisible pour les interfaces. Les titres peuvent conserver une police avec empattement élégante, mais les textes administratifs devront rester lisibles dans une police sans empattement. Les espacements et tailles finales seront documentés après validation des maquettes.

## 14. Mise en forme

L'interface utilise une grille fluide, un contenu limité à 1160 px, des cartes et une hiérarchie responsive. Les boutons et champs visent **44 px** de hauteur; les titres et espacements sont fluides et adaptés aux vues mobiles. Les tailles exactes sont des décisions d'interface à vérifier sur téléphone, tablette et ordinateur, et non des exigences imposées par le cahier. [Source : Material Design - Spacing methods](https://m3.material.io/foundations/layout/understanding-layout/spacing)

## 15. Couleurs et accessibilité

Le seuil WCAG AA retenu est **4,5:1** pour le texte courant et **3:1** pour le grand texte. Le critère amélioré de taille des cibles recommande **44 × 44 pixels CSS**; Saxia vise cette dimension pour les contrôles importants. Les couleurs ne sont jamais la seule indication d'un état. [Sources : W3C WCAG 2.2 - Contrast Minimum](https://www.w3.org/TR/WCAG22/#contrast-minimum), [W3C - Target Size Enhanced](https://www.w3.org/WAI/WCAG22/Understanding/target-size-enhanced.html)

Les valeurs finales de contraste devront être calculées pour chaque combinaison utilisée dans les maquettes. Aucun blanc sur rose très clair ne sera conservé si le calcul ne respecte pas les seuils.

## 16. Design system

Un design system rassemble les couleurs, la typographie, les espacements, les composants et leurs règles d'utilisation. Pour Saxia, il sera représenté par une charte graphique simple et par des composants communs : boutons, champs, tableaux, cartes, alertes, modales et indicateurs.

Cette bibliothèque interne évitera les styles différents d'un écran à l'autre. Chaque composant devra avoir au moins un état normal, survol, focus, désactivé, chargement, succès ou erreur selon son usage.

## 17. Maquettes

Les maquettes, la charte, les deux personas et leurs parcours sont conservés dans `docs/maquettes/`, `docs/charte-graphique.md` et `docs/personas-parcours.md`. Les vues PHP ont maintenant des routes propres pour l'accueil, le catalogue, les listes, les détails, les formulaires, la 404 et l'accès interdit.

Les maquettes devront inclure les états vide, chargement, succès et erreur. Elles seront mises dans `docs/maquettes/` au format PDF, PNG ou lien HTML partagé. [Source : Figma - Presentations and prototypes](https://help.figma.com/hc/fr/articles/360040314193)

## 18. Test utilisateur

Le protocole prévoit au moins deux personnes, avec tâches cliente et vendeuse, et une grille de résultats vierge dans `docs/maquettes/test-utilisateur.md`. Les tests réels ne sont pas encore réalisés; aucun résultat ni changement issu de participants n'est inventé.

Entre trois et cinq utilisateurs permettent souvent d'identifier plusieurs problèmes importants avec peu de moyens. Les résultats devront être résumés avec les changements apportés aux maquettes. [Source : Nielsen Norman Group - How to Conduct a Heuristic Evaluation](https://www.nngroup.com/articles/how-to-conduct-a-heuristic-evaluation/)

## 19. Choix technologiques

PHP 8.2 a été retenu car il est la technologie imposée par le contexte du TP et fournit les fonctions modernes pour les mots de passe, les sessions et PDO. FlightPHP a été retenu pour sa légèreté, ses routes simples et sa courbe d'apprentissage adaptée à ce projet. SQLite a été retenu pour sa base dans un seul fichier et son absence de serveur séparé, mais il peut être moins adapté à une forte concurrence.

Le projet doit conserver Composer pour gérer FlightPHP et ses dépendances. Cette solution facilite l'installation avec `composer install` et évite de télécharger le framework directement dans les fichiers du projet.

### Réinitialisation de mot de passe et journal d'audit

La réinitialisation est implémentée avec un serveur SMTP configuré par variables d'environnement. La base ne conserve que l'empreinte SHA-256 du jeton aléatoire; le lien expire après une heure et ne peut être utilisé qu'une fois. L'envoi utilise PHPMailer, TLS/SSL et une configuration séparée des sources.

Le journal `audit_logs` enregistre l'acteur, son rôle, le type d'action, l'entité concernée et des détails non sensibles. Son écran est réservé au rôle Admin. Les mots de passe, les jetons et les secrets SMTP ne sont jamais journalisés. Corbeille et historique détaillé ne sont pas inclus dans le périmètre retenu.

## 20. Points encore ouverts

- les noms du binôme et les numéros ETU ;
- le choix définitif de l'hébergement et la configuration HTTPS/SMTP ;
- la réalisation des tests d'interface avec au moins deux personnes et les corrections qui en découleront ;
- les tests visuels réels sur mobile, tablette, clavier et outils de contraste ;
- l'expiration automatique éventuelle des commandes non payées ;
- l'intégration réelle d'un prestataire Mobile Money : le parcours actuel est une simulation pédagogique ;
- la durée de conservation des données après suppression logique.
