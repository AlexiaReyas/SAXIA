# Saxia : ce qui reste à faire pour le TP

Le fichier `index.html` est un **prototype visuel** (données en mémoire, pas de PHP). Cette liste dit ce qu'il faut encore construire dans le vrai projet FlightPHP + SQLite pour être conforme au cahier des charges.

## 1. Priorité haute (démonstration)

- [ ] Remplacer chaque écran du prototype par une **route Flight** (`/catalogue`, `/commandes`, `/commandes/12`, `/clientes/4`, `/stock`, `/comptes`, `/profil`…)
- [ ] **Suppression logique** : colonne `archived_at` (ou `actif`) sur `User`, `Product`, `Customer` ; interdire la suppression définitive d'un élément lié à des commandes
- [ ] **Commande par la vendeuse** pour une cliente sans compte (`Customer.user_id` facultatif)
- [ ] **Statuts de commande** dans le schéma : `attente`, `payee`, `livraison`, `livree`, `annulee` (contrainte `CHECK`)
- [ ] **Annulation / expiration** : une commande non payée remet le stock en place
- [ ] **Tableau de bord** avec indicateurs et graphique, calculés en SQL (`GROUP BY statut`)
- [ ] Livraison impossible avant paiement : **vérifier côté serveur**, pas seulement en cachant le bouton

## 2. Base de données

- [ ] Table `Category` (type de sac) liée à `Product` par clé étrangère
- [ ] `schema.sql`, `seed.sql` (sacs **fictifs**), `init.php`
- [ ] Prix et quantités en entiers, `CHECK (stock >= 0)`, `CHECK (prix > 0)`
- [ ] Index sur les colonnes filtrées (`statut`, `client_id`)
- [ ] Schéma du modèle de données (image) dans `docs/`

## 3. Listes, fiches et formulaires

- [ ] Pagination `LIMIT/OFFSET`, tri avec **liste blanche** de colonnes, recherche et filtres par requêtes préparées
- [ ] Fiche commande avec ses lignes et fiche cliente avec ses commandes, en un `JOIN` (éviter le problème N+1)
- [ ] Page **404** pour une route ou un identifiant inexistant, distincte de « accès interdit »
- [ ] Validation **côté serveur** de tous les formulaires, jeton CSRF, redirection après envoi
- [ ] Profil : changement de mot de passe avec **ancien mot de passe** demandé

## 4. Sécurité

- [ ] `password_hash()` / `password_verify()`, jamais de mot de passe en clair
- [ ] `require_role()` sur **chaque** route, et filtrage par propriétaire (une cliente ne lit que ses commandes)
- [ ] Test écrit : changer l'identifiant dans l'adresse (`/commandes/12`) avec un autre compte
- [ ] Messages d'erreur sans détail technique
- [ ] **Photos de sacs** : dossier `public/uploads/`, nom aléatoire, vérification du vrai type (`finfo`) et de la taille, seul le chemin en base
- [ ] **Paiement Mobile Money** : simulé dans le prototype. Noter dans les « points ouverts » qu'une vraie intégration passe par l'API de l'opérateur

## 5. Design (section 9 de la todo list)

- [ ] 2 personas (vendeuse, cliente) et 2 parcours
- [ ] Charte graphique : couleurs, polices, espacements, composants (`docs/charte-graphique.md`)
- [ ] Tableau des **contrastes** vérifiés avec les outils du navigateur, avec une source citée
- [ ] Maquettes : connexion, catalogue, panier, paiement, tableau de bord, listes, formulaires, confirmation de suppression, 404 et accès interdit
- [ ] États : chargement, succès, erreur, vide, désactivé
- [ ] Test des maquettes avec au moins 2 personnes, modifications notées
- [ ] Test mobile, tablette, ordinateur ; navigation au clavier ; zones tactiles de 44 px minimum

## 6. Documents à rendre

- [ ] Note de recherche : une réponse de 3 à 5 lignes par piste, avec au moins une source
- [ ] Justifier la correspondance des rôles (Cliente, Vendeuse, Admin) avec ceux du cahier
- [ ] README final et fichier de suivi d'avancement rempli
- [ ] Journal de séance, contributions de chaque membre, lien du dernier commit
- [ ] Noms et numéros ETU du binôme

## 7. Niveau 3 (facultatif)

- [ ] Mot de passe oublié par e-mail
- [ ] Corbeille, historique, journal des actions `AuditLog`

## 8. Dernière vérification : scénario de démonstration

1. S'inscrire
2. Créer une cliente et une commande
3. Filtrer une liste
4. Tenter une action interdite
5. Supprimer (archiver) avec confirmation
6. Consulter le tableau de bord
