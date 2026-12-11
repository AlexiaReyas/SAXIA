# Saxia : gestion d'une boutique de sacs

Application web de gestion pour **Saxia**, une petite boutique en ligne de sacs pour femmes lancée à Madagascar. Elle permet de suivre les clientes, les sacs et les commandes, et offre une vitrine publique pour présenter le catalogue.

Projet réalisé en binôme dans le cadre du TP « Application de gestion » (ITUniversity, décembre 2026).

## Contexte

Saxia vend ses sacs d'abord via une page Facebook. Les commandes arrivent par message (Facebook, WhatsApp) et étaient suivies à la main : difficile de savoir qui a commandé quoi, ce qui reste en stock et ce qui est payé ou livré. L'application centralise tout cela en un seul endroit.

## Binôme

| Membre | Numéro étudiant |
|---|---|
| … | ETU … |
| … | ETU … |

## Technologies

| Outil | Rôle | Pourquoi ce choix |
|---|---|---|
| PHP 8.x | Langage serveur | Imposé par le TP |
| [FlightPHP](https://docs.flightphp.com) | Micro-framework : routes et réponses | Léger, facile à comprendre pour apprendre les routes |
| SQLite (PDO) | Base de données | Un seul fichier, aucune installation de serveur |
| Composer | Gestion des dépendances | Installe Flight en une commande |

## Rôles

| Rôle | Qui est-ce ? | Correspondance avec le cahier des charges |
|---|---|---|
| **Visiteur** | Personne non connectée | Visiteur |
| **Cliente** | Cliente inscrite sur le site | Utilisateur |
| **Vendeuse** | Personne qui gère la boutique et saisit les commandes | Gestionnaire |
| **Admin** | Responsable des comptes et des droits | Administrateur |

> Le cahier des charges définit quatre rôles génériques. Pour Saxia, ils sont renommés et adaptés au contexte : la cliente a son propre espace, et la vendeuse regroupe la saisie des commandes et la gestion de l'activité. Ce choix est à justifier dans la note de recherche.
>
> Correspondance retenue : Visiteur → Visiteur, Utilisateur → Cliente, Gestionnaire → Vendeuse, Administrateur → Admin. La Cliente représente le compte acheteur; la Vendeuse regroupe la gestion commerciale et la saisie des commandes reçues par Facebook ou WhatsApp. L’Admin conserve les fonctions réservées aux comptes et au journal d’audit.

### Droits par rôle

| Action | Visiteur | Cliente | Vendeuse | Admin |
|---|---|---|---|---|
| Voir la vitrine et le catalogue | oui | oui | oui | oui |
| S'inscrire et se connecter | oui | oui | oui | oui |
| Modifier son profil et son mot de passe | non | oui | oui | oui |
| Voir ses propres commandes | non | oui | non | non |
| Consulter et gérer toutes les commandes | non | non | oui | oui |
| Passer une commande | non | oui | oui | oui |
| Voir la liste de toutes les clientes | non | non | oui | oui |
| Gérer les commandes (statut, paiement, livraison) | non | non | oui | oui |
| Gérer les sacs, les types et les stocks | non | non | oui | oui |
| Voir le tableau de bord | non | non | oui | oui |
| Gérer les comptes et les droits | non | non | non | oui |
| Gérer la corbeille (restaurer ou supprimer définitivement clientes, sacs ou catégories) | non | non | non | oui |

> Règle importante : une cliente ne voit **que ses propres données**. Les droits sont vérifiés côté serveur sur chaque route, pas seulement en cachant les boutons. Test prévu : changer l'identifiant dans l'adresse pour tenter d'ouvrir la commande d'une autre cliente.

## Fonctionnalités

**Niveau 1, socle**
- Inscription (crée un compte Cliente), connexion, déconnexion
- Quatre rôles : Visiteur, Cliente, Vendeuse, Admin
- Gestion des clientes par la vendeuse : liste paginée, détail, création et modification; suppression définitive réservée à l’admin, avec confirmation et contrôle des dépendances

**Niveau 2, complet** *(à cocher selon l'avancement)*
- [x] Catalogue public, gestion des sacs, des catégories et des stocks
- [x] Création et gestion des commandes et des lignes de commande
- [x] Espace Cliente : panier, mes commandes et passage d'une commande
- [x] Tri, recherche, filtres et pagination
- [x] Tableau de bord (indicateurs et graphique)
- [x] Profil et changement de mot de passe
- [x] Fiches cliente avec historique de commandes et fiches commande avec lignes liées
- [x] Photos produit enregistrées sous un nom aléatoire après validation serveur
- [x] Panier en session serveur et parcours de paiement explicitement simulé

**Niveau 3, avancé**
- [x] Mot de passe oublié et réinitialisation par e-mail (SMTP configurable)
- [x] Vérification d’adresse e-mail par jeton expirant et à usage unique (SMTP configurable)
- [x] Journal d’audit des actions
- [x] Corbeille, restauration individuelle et suppression définitive réservée à l’admin
- [x] Alertes de stock bas (seuil 5) et de commandes ouvertes datant d’au moins 7 jours
- [x] Préférences persistées par compte : langue français/anglais et notifications du tableau de bord
- [x] Historique des changements de statut de commande
- [x] Message hors ligne et réessai idempotent pour la création d’une commande

### Vérifications restantes avant validation finale

- [ ] Installer PHP et exécuter les scripts `tests/*.php`, dont les tests ajoutés pour la corbeille, les préférences et les réessais de commande.
- [ ] Configurer un serveur SMTP de test et vérifier l’inscription, la vérification d’adresse et la réinitialisation de mot de passe.
- [ ] Tester dans un navigateur la perte de connexion pendant une soumission, la conservation de la saisie et la reprise.
- [ ] Vérifier les préférences après reconnexion dans un autre navigateur et relire les écrans en français/anglais.
- [ ] Refaire les contrôles d’accès, notamment corbeille, journal d’audit, préférences et isolation des commandes clientes.
- [ ] Faire la revue responsive sur téléphone et ordinateur avec les deux membres du binôme.

## Installation

### Prérequis

- PHP 8.2 ou plus
- Composer
- Extensions `pdo_sqlite`, `mbstring` et `fileinfo` activées (PowerShell : `php -m | Select-String 'pdo_sqlite|mbstring|fileinfo'`)

### Étapes

```bash
# 1. Récupérer le projet
git clone https://github.com/AlexiaReyas/SAXIA.git
cd SAXIA

# 2. Installer les dépendances
composer install

# 3. Créer la base de données avec les données de démonstration
php database/init.php

# 4. Lancer le serveur local
php -S localhost:8000 -t public
```

Ouvrir ensuite <http://localhost:8000> dans le navigateur.

### Configuration SMTP pour les réinitialisations

Le formulaire de mot de passe oublié est disponible à `/forgot-password`; la vérification d’adresse est demandée à l’inscription. Pour envoyer les liens, définir les variables d’environnement avant de lancer PHP : `SMTP_HOST`, `SMTP_PORT`, `SMTP_USERNAME`, `SMTP_PASSWORD`, `SMTP_ENCRYPTION` (`tls` ou `ssl`), `MAIL_FROM_EMAIL`, et éventuellement `MAIL_FROM_NAME` et `SAXIA_BASE_URL`. Les identifiants SMTP ne doivent jamais être ajoutés au dépôt. Sans ces variables, l’application indique explicitement que l’envoi n’est pas configuré et les comptes non vérifiés ne peuvent pas se connecter.

Le journal d’audit est consultable uniquement par un Admin à `/admin/audit`. Il enregistre les actions et identifiants d’entités, mais ni les mots de passe, ni les jetons de réinitialisation ou de vérification. La corbeille est disponible à `/admin/trash`. La suppression définitive est bloquée tant que l’élément a des dépendances. Une catégorie supprimée déplace également ses sacs dans la corbeille; restaurer la catégorie ne restaure pas automatiquement ces sacs. Une commande est considérée en retard si elle n’est ni livrée ni annulée et si sa date de création remonte à au moins 7 jours.

Les sessions sont limitées à 30 minutes d’inactivité et 8 heures au total; le cookie est HTTP-only, SameSite=Lax et Secure sur HTTPS. Ce sont des choix de projet à réévaluer selon le contexte d’hébergement, suivant les recommandations OWASP sur les délais d’expiration.

### Comptes de démonstration

| Rôle | E-mail | Mot de passe |
|---|---|---|
| Admin | admin@saxia.test | `Saxia2026!` |
| Vendeuse | vendeuse@saxia.test | `Saxia2026!` |
| Cliente | cliente@saxia.test | `Saxia2026!` |

> Ces comptes servent uniquement pour la démonstration. Les mots de passe sont stockés hachés dans la base. Ne jamais les réutiliser ailleurs.

## Structure du projet

```
saxia/
├── public/            # Point d'entrée HTTP
├── app/
│   ├── controllers/   # Authentification, clientes, catalogue, commandes, profil
│   ├── models/        # Accès PDO à SQLite et repositories
│   ├── services/      # Envoi d’e-mails SMTP
│   ├── views/         # Pages HTML et états d'erreur
│   └── routes.php     # Routes FlightPHP et contrôles de session/rôle
├── database/
│   ├── schema.sql     # Création des tables
│   ├── seed.sql       # Données de démonstration (produits fictifs)
│   ├── init.php       # Script qui crée saxia.sqlite
│   ├── verify.php     # Vérification rapide de la base et des comptes de démo
│   └── saxia.sqlite   # Base générée (non versionnée)
├── docs/              # Schéma du modèle de données, maquettes, note de recherche
├── composer.json
├── composer.lock
├── .gitignore
└── README.md
```

Lancer `php database/verify.php` pour vérifier la connexion PDO et les principales données de démonstration.
Lancer `php tests/demo-scenario.php` pour rejouer les principaux parcours sur une base SQLite en mémoire; le script ne modifie pas `database/saxia.sqlite` et affiche un résultat pour chaque étape.

## Écrans et parcours

Chaque écran a sa route FlightPHP, sans prototype monopage : `/` (accueil), `/catalog` et `/catalog/{id}`, `/customers` et `/customers/{id}`, `/products`, `/orders` et `/orders/{id}`, `/cart`, `/profile` et `/dashboard`. Les routes de gestion et de commande vérifient le rôle côté serveur.

Pour une cliente, le parcours est : choisir un sac → ajouter au panier → valider la commande → effectuer une simulation de paiement → suivre la commande. Le stock est réservé lors de la validation, pas lors de l’ajout au panier.

**Lignes de commande :** après la création, les sacs, quantités et prix unitaires ne sont pas modifiables. Le prix unitaire est enregistré dans la ligne au moment de la commande afin de préserver l’historique, même si le prix du sac change ensuite. Une commande non livrée peut être annulée puis recréée pour corriger une erreur; les lignes livrées ou annulées restent conservées.

## Modèle de données

Entités : `User` (compte), `Customer` (cliente), `Category` (type de sac), `Product` (sac), `Order` (commande), `OrderLine` (ligne de commande).

Relations principales :
- un compte (`User`) a un rôle : visiteur (non connecté, donc sans compte), cliente, vendeuse ou admin
- une cliente (`Customer`) peut être liée à un compte `User` : cette liaison est facultative, car une cliente qui commande par Facebook ou WhatsApp est saisie par la vendeuse sans avoir de compte
- une cliente passe plusieurs commandes
- une commande contient plusieurs lignes
- chaque ligne concerne un sac
- un sac appartient à un type de sac
- les photos facultatives sont stockées dans `public/uploads/products/` avec un nom aléatoire; seule leur adresse relative est conservée en base. Les fichiers acceptés sont JPEG, PNG ou WebP, dans la limite de 5 Mo.

Le schéma complet (attributs, types, clés, contraintes) est dans `docs/` et dans `database/schema.sql`.

## Livrables

- [x] Dépôt Git avec ce README
- [x] Script SQL du schéma et jeu de données de démonstration (`database/`)
- [x] Maquettes interactives, charte graphique et protocole de test (`docs/maquettes/`, `docs/charte-graphique.md`)
- [x] Application fonctionnelle (scénario automatisé vérifié par `php tests/demo-scenario.php`)
- [x] Note de recherche (`docs/note-de-recherche.md`)

## Démonstration prévue

1. S'inscrire (compte Cliente)
2. Se connecter en Vendeuse, créer une cliente et une commande
3. Filtrer une liste
4. Tenter une action interdite (ex. une Cliente qui ouvre la liste de toutes les clientes, ou la commande d'une autre cliente)
5. Supprimer avec confirmation
6. Consulter le tableau de bord

## Choix de conception et points ouverts

- **Paiement :** aucune API Mobile Money n’est intégrée. Le bouton de paiement est une simulation pédagogique, sans contact opérateur ni transfert d’argent. En production, seule une confirmation fiable du paiement permettra à la vendeuse de passer la commande en préparation; cette règle est vérifiée côté serveur.
- **Stock réservé :** le stock est réservé à la validation de la commande. L’annulation d’une commande non livrée restitue les quantités. Une commande non payée peut donc rester en attente jusqu’à son annulation; l’expiration automatique n’est pas incluse.
- **Photos :** type MIME réel vérifié avec `fileinfo` et `getimagesize()`, taille contrôlée côté serveur, nom cryptographiquement aléatoire et chemin relatif enregistré en base. Le navigateur ne décide ni du type ni du nom du fichier.
- **Suppression :** la vendeuse peut gérer les clientes, sacs et catégories, mais seule l’admin peut les supprimer définitivement. Une cliente ayant un compte ou une commande, un sac présent dans une ligne de commande, ou une catégorie contenant des sacs ne peut pas être supprimé. Ces règles préservent les comptes et l’historique commercial; les lignes déjà archivées par `deleted_at` restent exclues des listes.
- **Données de démonstration :** `seed.sql` contient des sacs fictifs, pas les vrais modèles de la boutique.
- **Hébergement :** non choisi pour l'instant, l'application tourne en local.
- **Droits des rôles :** les contrôles sont côté serveur; le test complet de chaque rôle et de l’isolation cliente reste à effectuer.
- **Mot de passe oublié :** le parcours est implémenté, mais l’envoi e-mail exige une configuration SMTP qui n’est pas fournie dans le dépôt.
- **Interface :** les maquettes, personas et parcours sont documentés; les tests avec deux personnes réelles et les contrôles visuels sur appareils restent à réaliser. Aucun résultat de test utilisateur n’est inventé.

## Règles de travail

- Une branche par fonctionnalité (`feature/clients`, `feature/auth`…), fusion dans `main` après relecture par l'autre membre
- Messages de commit courts et au présent (`Ajoute la liste des clientes`)
- `vendor/` et `database/saxia.sqlite` sont exclus du dépôt via `.gitignore`

## Licence

Projet pédagogique, usage académique.