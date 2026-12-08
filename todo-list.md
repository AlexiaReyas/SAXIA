# Todo list - projet Saxia

## 1. Organisation du projet

- [ ] Ajouter les noms, prénoms et numéros ETU du binôme.
- [x] Confirmer Saxia comme contexte définitif.
- [x] Créer ou confirmer le dépôt Git partagé : https://github.com/AlexiaReyas/SAXIA.git
- [x] Ajouter un `.gitignore` pour `vendor/` et `database/saxia.sqlite`.
- [ ] Définir les règles de branche et les conventions de commit.

## 2. Environnement de développement

- [x] Installer PHP 8.1 ou une version ultérieure — PHP 8.2.12 installé.
- [x] Installer Composer — Composer 2.11.3 installé.
- [x] Activer l’extension `pdo_sqlite` — vérifiée avec `php -m`.
- [x] Installer FlightPHP avec Composer — FlightPHP 3.19.5 installé.
- [ ] Vérifier que les deux membres disposent d’un environnement comparable.
- [x] Tester une première route affichant « Hello » — route `/` créée dans `public/index.php`.

## 3. Recherche et documentation

- [x] Définir précisément les droits des quatre rôles — tableau dans `docs/note-de-recherche.md`.
- [x] Répondre aux pistes d’authentification, d’autorisation et de navigation — voir `docs/note-de-recherche.md`.
- [x] Documenter les choix concernant les listes, les formulaires et les suppressions — voir `docs/note-de-recherche.md`.
- [x] Expliquer les choix du modèle de données, du framework et de SQLite — voir `docs/note-de-recherche.md`.
- [x] Ajouter au moins une source fiable par réponse — voir `docs/note-de-recherche.md`.
- [x] Justifier les tailles, couleurs, contrastes et zones tactiles — voir `docs/note-de-recherche.md`.
- [x] Relever clairement les points encore ouverts — voir `docs/note-de-recherche.md`.

## 4. Base de données

- [x] Créer les tables `User`, `Customer`, `Category`, `Product`, `Order` et `OrderLine`.
- [x] Définir les clés primaires, les clés étrangères et les contraintes.
- [x] Choisir les règles de suppression logique ou définitive.
- [x] Écrire `database/schema.sql`.
- [x] Écrire `database/seed.sql` avec des données fictives.
- [x] Créer `database/init.php`.
- [x] Générer automatiquement `database/saxia.sqlite`.
- [x] Tester la connexion PDO depuis l’application — vérification dans `database/verify.php`.

## 5. Architecture FlightPHP

- [x] Créer les dossiers `public`, `app/controllers`, `app/models`, `app/views` et `database`.
- [x] Configurer le point d’entrée `public/index.php`.
- [x] Définir les routes dans `app/routes.php`.
- [x] Ajouter une gestion centralisée des erreurs.
- [x] Prévoir une page 404 pour les routes et identifiants inexistants.
- [x] Vérifier les droits côté serveur sur chaque route protégée — fonction `require_role()` dans `app/routes.php`.

## 6. Niveau 1 - socle

- [x] Réaliser l’inscription.
- [x] Hacher les mots de passe avec `password_hash()` et les vérifier avec `password_verify()`.
- [x] Réaliser la connexion et la déconnexion.
- [x] Gérer les quatre rôles.
- [x] Afficher la liste des clientes avec pagination.
- [x] Ajouter la recherche, le tri et les filtres sur la liste.
- [x] Ajouter la fiche détaillée d’une cliente.
- [x] Réaliser la création et la modification des clientes.
- [x] Valider les formulaires côté serveur.
- [x] Prévenir les doubles envois avec CSRF et redirection après traitement.
- [x] Ajouter une confirmation avant suppression.
- [x] Tester l’accès interdit à une route réservée.

## 7. Niveau 2 - fonctions complètes

- [x] Gérer les catégories de sacs.
- [x] Gérer les sacs et leurs stocks.
- [x] Gérer les commandes et leurs lignes.
- [x] Ajouter l’espace « Mes commandes » pour une cliente.
- [x] Permettre à une vendeuse de modifier les statuts.
- [x] Ajouter la pagination, la recherche et les filtres aux principales listes.
- [x] Préparer quelques indicateurs pertinents.
- [x] Ajouter un graphique au tableau de bord.
- [x] Permettre la modification du profil.
- [x] Permettre le changement de mot de passe.

## 8. Niveau 3 - avancé

- [x] Définir si la fonctionnalité de mot de passe oublié est réalisable — faisable avec SMTP configuré par variables d’environnement.
- [x] Ajouter la réinitialisation par e-mail avec jeton à usage unique et à durée limitée.
- [ ] Ajouter une corbeille — non retenue dans le périmètre actuel.
- [ ] Ajouter un historique des modifications — non retenu dans le périmètre actuel.
- [x] Ajouter un journal des actions `AuditLog`, visible uniquement par Admin.
- [ ] Configurer les variables SMTP dans l’environnement de déploiement.

## 9. Design et maquettes

- [x] Créer une persona vendeuse — hypothèse à valider avec les personnes utilisatrices.
- [x] Créer une persona cliente — hypothèse à valider avec les personnes utilisatrices.
- [x] Dessiner les parcours principaux des deux profils.
- [x] Définir la charte graphique avec les couleurs Saxia.
- [x] Ajouter les versions du logo — SVG de maquette et visuels originaux fournis.
- [x] Calculer les contrastes des principales combinaisons de couleurs.
- [x] Définir les polices, les espacements, la grille et la hiérarchie.
- [x] Maquetter la page de connexion.
- [x] Maquetter le tableau de bord.
- [x] Maquetter les listes, les détails et les formulaires.
- [x] Maquetter la confirmation de suppression.
- [x] Maquetter les pages 404 et accès interdit.
- [x] Maquetter les états chargement, succès, erreur, vide et désactivé.
- [ ] Tester les maquettes avec au moins deux personnes — protocole dans `docs/maquettes/test-utilisateur.md`.
- [ ] Noter les modifications issues des tests

## 10. Interface finale

- [ ] Implémenter le menu selon les rôles.
- [ ] Utiliser les composants visuels dans toute l’application.
- [ ] Afficher clairement le nom du rôle connecté.
- [ ] Ajouter les messages de succès et d’erreur.
- [ ] Ajouter les états de chargement et de liste vide.
- [ ] Empêcher les actions interdites côté interface et côté serveur.
- [ ] Tester l’affichage sur mobile, tablette et ordinateur.
- [ ] Vérifier les zones tactiles et la navigation au clavier.
- [ ] Vérifier les contrastes avec les outils de navigateur.

## 11. Vérifications et sécurité

- [ ] Tester l’inscription.
- [ ] Tester la connexion avec un mauvais mot de passe.
- [ ] Tester la déconnexion.
- [ ] Tester une action réservée avec un rôle insuffisant.
- [ ] Modifier un identifiant dans l’adresse pour vérifier l’isolation des données.
- [ ] Tester une suppression avec confirmation.
- [ ] Tester un identifiant inexistant.
- [ ] Vérifier qu’aucune erreur technique n’est affichée aux utilisateurs.
- [ ] Vérifier que les mots de passe ne sont jamais stockés en clair.
- [ ] Vérifier les validations côté serveur, pas seulement côté navigateur.

## 12. Livrables

- [ ] Finaliser le README.
- [ ] Ajouter les scripts SQL.
- [ ] Ajouter les données de démonstration.
- [ ] Ajouter les maquettes dans `docs/maquettes/`.
- [ ] Ajouter la charte graphique.
- [ ] Ajouter le schéma du modèle de données.
- [ ] Ajouter la note de recherche.
- [ ] Citer les sources utilisées.
- [ ] Remplir le fichier de suivi d’avancement.
- [ ] Compléter le journal de séance.
- [ ] Ajouter les contributions de chaque membre.
- [ ] Ajouter le lien vers le dernier commit.
- [ ] Vérifier que le dépôt contient tous les fichiers nécessaires.

## 13. Dernières vérifications

- [ ] Réaliser entièrement le scénario de démonstration.
- [ ] Créer une cliente depuis l’interface.
- [ ] Créer une commande.
- [ ] Filtrer une liste.
- [ ] Tenter une action interdite.
- [ ] Supprimer un élément avec confirmation.
- [ ] Consulter le tableau de bord.
- [ ] Vérifier que les deux membres savent présenter toutes les fonctionnalités.
