# Suivi d'avancement du binôme

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (user git) | OnjaRasolofoniaina |
| ETU 1 (numéro étudiant du membre 1) | ETU003941 |
| Membre 2 (user git) | AlexiaReyas |
| ETU 2 (numéro étudiant du membre 2) | ETU004215 |
| Contexte choisi (gargote, papeterie, autre) | Magasin de sacs |
| Nom du projet | SAXIA |
| Adresse du dépôt Git | https://github.com/AlexiaReyas/SAXIA.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Organisation du binôme | À faire | … |
| 2 | Environnement installé | À faire | … |
| 3 | Premier « Hello » avec Flight | À faire | … |
| 4 | Cahier des charges lu et note de recherche commencée | En cours | … |
| 5 | Modèle de données et base SQLite | En cours | … |
| 6 | Première entité de bout en bout (clients) | En cours | … |
| 7 | Authentification et rôles | En cours | … |
| 8 | Maquettes et retours visuels | En cours | … |
| 9 | Jalon de fin de séance | En cours | … |

---

## Étape 1 : Organisation du binôme

- [ ] Contexte et nom du projet choisis
- [ ] Dépôt Git partagé créé, les deux membres y ont accès
- [ ] `.gitignore` en place (au minimum `vendor/`)
- [ ] Règles de travail écrites (branches, messages de commit)

**Répartition du travail pour cette étape :** …

**Difficultés rencontrées :** …

---

## Étape 2 : Environnement

- [ ] PHP installé (version : …)
- [ ] Composer installé (version : …)
- [ ] Extension `pdo_sqlite` présente (vérifiée avec `php -m`)
- [ ] Environnement identique ou comparable chez les deux membres

**Difficultés rencontrées et solutions trouvées :** …

---

## Étape 3 : Premier « Hello » avec Flight

- [ ] FlightPHP installé
- [ ] Une première route répond dans le navigateur
- [ ] Choix de départ : minimal / squelette (barrer la mention inutile)
- [ ] Le rôle de chaque dossier ou fichier principal est compris

**Explication, en 3 lignes, du chemin parcouru par une requête (navigateur, route, réponse) :**

…

---

## Étape 4 : Cahier des charges et note de recherche

- [ ] Cahier des charges lu par les deux membres
- [x] Rôles et droits de chaque rôle définis (tableau ci-dessous)
- [x] Réponses aux pistes de recherche commencées

**Droits par rôle :**

| Action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|---|---|---|---|
| … | … | … | … | … |

**Pistes de recherche traitées :**

| Piste | Réponse en 3 à 5 lignes | Source consultée |
|---|---|---|
| … | … | … |

---

## Étape 5 : Modèle de données et base SQLite

- [x] Attributs, types, clés et contraintes définis pour chaque entité
- [ ] Schéma du modèle dessiné (image ou fichier ajouté au dépôt)
- [x] Fichier `schema.sql` écrit
- [x] Fichier `seed.sql` avec des données de démonstration
- [x] Base SQLite créée à partir des scripts
- [x] Connexion PDO fonctionnelle

**Entités retenues et choix importants (clés, contraintes, suppression logique ou non) :**

User, Customer, Category, Product, Order et OrderLine. Les clés étrangères protègent l'historique; les suppressions définitives clientes/sacs/catégories sont réservées à l'admin et refusées si des données y sont liées. Le prix unitaire est copié dans chaque ligne de commande. `deleted_at` exclut les éléments archivés des listes.

**Difficultés rencontrées :** …

---

## Étape 6 : Première entité de bout en bout (clients)

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Liste | [x] | … | … |
| Pagination | [ ] | … | … |
| Détail | [ ] | … | … |
| Page 404 pour un identifiant inexistant | [ ] | … | … |
| Formulaire de création avec validation côté serveur | [x] | … | … |
| Modification | [ ] | … | … |
| Suppression avec confirmation | [x] | … | … |

**Choix techniques justifiés (organisation du code, gestion des erreurs, validation) :**

Contrôleurs séparés des repositories PDO; validation côté serveur, requêtes préparées, jetons CSRF, listes de tri en liste blanche et redirection après succès.

---

## Étape 7 : Authentification et rôles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Inscription | [x] | … | … |
| Connexion avec mot de passe haché | [ ] | … | … |
| Déconnexion | [ ] | … | … |
| Protection des pages selon le rôle | [ ] | … | … |
| Contrôle des droits sur chaque route | [ ] | … | … |

**Test de sécurité réalisé (exemple : changer l'identifiant dans l'adresse) et résultat :**

Scénario automatisé : l'appel d'une suppression réservée à l'admin avec le rôle Cliente reçoit 403; la suppression n'atteint pas le repository. Le test d'isolation par changement d'identifiant d'une commande reste à effectuer.

---

## Étape 8 : Maquettes et retours visuels

- [x] Croquis ou maquettes des écrans principaux ajoutés au dépôt
- [x] Messages de succès et d'erreur présents
- [x] État « liste vide » présent
- [x] Indicateur de chargement ou retour après une action

**Décisions de design prises (couleurs, polices, composants) :** Bordeaux `#600031`, rose poudré `#DFCBD6`, fond crème `#FBF3F6`; Cormorant Garamond pour les titres et Raleway pour le texte. Les cibles mesurées font au moins 44 px, les champs/boutons 48 px; le style responsive utilise 860 px et 680 px comme seuils de projet. Détails et sources : `docs/charte-graphique.md`.

---

## Étape 9 : Jalon de fin de séance

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` expliquant comment installer et lancer le projet
- [x] Base SQLite créée par script
- [x] Liste des clients affichée depuis la base

**Adresse du dernier commit : dc1b111**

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

---

## Usage de l'IA

Dates et membres non fournis : les champs correspondants restent à compléter par le binôme. Les vérifications listées sont les résultats réellement obtenus.

| Date | Usage réel et modifications apportées | Vérification effectuée |
|---|---|---|
| … | A — Correction de l’unicité des e-mails actifs après suppression logique; migration du schéma et alignement du contrôle PHP. | `php tests/customer-email-reuse.php` : PASS. |
| … | B — Tri serveur par liste blanche, filtres, pagination conservant les paramètres et recherche différée sur les listes. | `php tests/list-filters.php` : PASS; `php tests/benchmark-order-list.php` : médiane 14,05 ms pour COUNT + page sur 10 000 commandes synthétiques (5 mesures, SQLite en mémoire). |
| … | C — Périodes du tableau de bord, indicateurs, chiffre d’affaires et graphique cohérents avec les filtres. | `php tests/dashboard-period.php` : PASS; comparaison des métriques, liste et graphique. |
| … | D — Erreurs liées aux champs, conservation des saisies, fils d’Ariane et états vides avec action. | Syntaxe PHP et tests A/B/C : PASS; erreurs de formulaire, valeurs conservées et rafraîchissement après création vérifiés dans le navigateur. |
| … | E — Suppression définitive réservée à l’admin, refus si dépendances et confirmation dans l’interface; règle expliquée dans le README. | `php tests/permanent-deletion.php` : PASS; régressions A/B/C et `php database/verify.php` : PASS. |
| … | F — Lignes de commande déclarées immuables après création; prix historique et règle de correction documentés dans le README et sur la fiche commande. | Routes et contrôleurs vérifiés : aucune route de modification des lignes; `php -l app/views/orders/show.php` : PASS. |
| … | G — Charte précisée avec valeurs responsive exactes, ton des messages et cibles mesurées; thème Saxia existant conservé. | Navigateur à 375, 768 et 1280 px : pas de débordement horizontal, tableau défilant sur mobile, menu accessible; contrôles à 48 px et liens de menu à 44 px. Ratios de contraste recalculés. |
| … | H — Ajout du script de scénario isolé et consignes de lancement; README précise les rôles, prérequis, règles de suppression et vérifications. | `php tests/demo-scenario.php` : 9 étapes PASS; `php database/verify.php` : 8 tables, 5 clientes, 4 produits, 7 commandes, mot de passe de démonstration valide. |
