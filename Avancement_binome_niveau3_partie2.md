# Suivi d'avancement du binôme : niveau 3, partie 2 (confort et robustesse)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (user git) | OnjaRasolofoniaina (nom/prénom à confirmer) |
| ETU 1 (numéro étudiant du membre 1) | ETU003941 |
| Membre 2 (user git) | AlexiaReyas (nom/prénom à confirmer) |
| ETU 2 (numéro étudiant du membre 2) | ETU004215 |
| Contexte choisi (gargote, papeterie, autre) | Magasin de sacs |
| Nom du projet | SAXIA |
| Adresse du dépôt Git | https://github.com/AlexiaReyas/SAXIA.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 3, partie 1 validée

- [x] Mot de passe oublié fonctionnel (jeton expirant et à usage unique; test de parcours à rejouer)
- [x] Vérification de l'adresse e-mail fonctionnelle (jeton unique de 24 h; envoi SMTP à configurer et tester)
- [x] Journal des actions sensibles consultable par l'administrateur (contrôle d'accès à rejouer)
- [x] Historique des changements de statut visible dans le détail d'une commande (test ajouté, non exécuté ici)
- [ ] Les tests de sécurité de la partie 1 sont réussis

**Points de la partie 1 encore fragiles à corriger avant de continuer :** Exécuter les tests PHP et refaire les essais des liens à usage unique avec une configuration SMTP de test. Vérifier également l'isolation des commandes en changeant l'identifiant dans l'URL.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Corbeille et restauration | En cours (code ajouté, tests PHP à exécuter) | … |
| 2 | Alertes du tableau de bord | En cours (code ajouté, tests PHP à exécuter) | … |
| 3 | Préférences de l'utilisateur | En cours (code ajouté, test multi-navigateur à faire) | … |
| 4 | Gestion de la perte de connexion | En cours (code ajouté, test navigateur à faire) | … |
| 5 | Contrôle qualité final | À faire | … |
| 6 | Jalon final du niveau 3 et démonstration | À faire | … |

---

## Étape 1 : Corbeille et restauration

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Écran de la corbeille (éléments dont `deleted_at` est rempli) | [x] | 11/12/2026 (implémenté; essai navigateur à faire) | À confirmer par le binôme |
| Restauration d'un élément | [x] | 11/12/2026 (implémenté; test PHP à exécuter) | À confirmer par le binôme |
| Suppression définitive depuis la corbeille, réservée à l'administrateur | [x] | 11/12/2026 (implémenté; test PHP à exécuter) | À confirmer par le binôme |
| Restauration et suppression définitive écrites dans le journal | [x] | 11/12/2026 (implémenté; test PHP à exécuter) | À confirmer par le binôme |
| Règle appliquée aux données liées lors d'une restauration | [x] | 11/12/2026 (implémenté; test PHP à exécuter) | À confirmer par le binôme |

**Règle retenue pour les données liées (exemple : restaurer un client restaure-t-il ses commandes ?) et justification :**

La restauration est individuelle : restaurer une catégorie ne restaure pas automatiquement ses sacs; un sac ne peut être restauré que si sa catégorie est active. Une cliente liée à un compte ou à des commandes ne peut pas être mise à la corbeille afin de préserver les relations. Les éléments qui ont encore des dépendances ne peuvent pas être supprimés définitivement. Ce choix évite de réactiver involontairement plusieurs données ou de casser l'historique.

**Question à trancher et réponse du binôme : faut-il vider la corbeille automatiquement après un certain délai ? Pourquoi ?**

Pas de vidage automatique retenu pour l'instant : une purge automatique pourrait effacer des données utiles par erreur. La suppression définitive reste une action manuelle d'administrateur; confirmer ce choix avec le binôme.

---

## Étape 2 : Alertes du tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Alerte de stock bas, avec un seuil défini | [x] | 11/12/2026 (implémenté; test PHP à exécuter) | À confirmer par le binôme |
| Alerte de commandes en retard | [x] | 11/12/2026 (implémenté; test PHP à exécuter) | À confirmer par le binôme |
| Alertes affichées avec un texte et une icône, pas la couleur seule | [x] | 11/12/2026 (implémenté; revue visuelle à faire) | À confirmer par le binôme |
| Lien de chaque alerte vers la liste filtrée correspondante | [x] | 11/12/2026 (implémenté; test navigateur à faire) | À confirmer par le binôme |
| Calcul des alertes réalisé côté base de données | [x] | 11/12/2026 (SQL vérifié avec SQLite) | À confirmer par le binôme |

**Définitions retenues :**

- Seuil de stock bas (valeur fixe ou propre à chaque produit) : seuil fixe de 5 unités inclusives (stock <= 5).
- Critère d'une commande en retard : commande non supprimée, dont le statut est en attente, confirmé ou préparé, créée depuis au moins 7 jours. Livrée et annulée sont exclues.

**Requête SQL de l'alerte de stock bas (à coller) :**

```sql
```sql
SELECT COUNT(*)
FROM products
WHERE deleted_at IS NULL
  AND is_active = 1
  AND stock <= 5;
```
```

---

## Étape 3 : Préférences de l'utilisateur

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table des préférences (par exemple `UserPreference`) ajoutée au schéma | [x] | 11/12/2026 (schéma SQLite vérifié) | À confirmer par le binôme |
| Choix de la langue (au moins deux langues pour les libellés principaux) | [x] | 11/12/2026 (libellés navigation et alertes) | À confirmer par le binôme |
| Activation et désactivation des notifications | [x] | 11/12/2026 (implémenté; test PHP à exécuter) | À confirmer par le binôme |
| Préférences enregistrées côté serveur | [x] | 11/12/2026 (repository et test ajoutés, PHP à exécuter) | À confirmer par le binôme |
| Préférences retrouvées après déconnexion puis connexion depuis un autre navigateur | [ ] | … | … |

**Organisation retenue pour les textes traduits (fichiers de langue, tableau, autre) et justification :**

Table `user_preferences` liée au compte `users`, avec une liste blanche de langues `fr`/`en` et un booléen de notifications. Les libellés traduits sont réunis dans un dictionnaire du gabarit d'en-tête et dans le tableau de bord pour éviter une dépendance supplémentaire; étendre la traduction aux autres écrans reste possible.

---

## Étape 4 : Gestion de la perte de connexion

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Message clair lorsqu'une requête échoue faute de réseau | [x] | 11/12/2026 (implémenté; test navigateur à faire) | À confirmer par le binôme |
| Saisie du formulaire conservée après l'échec | [x] | 11/12/2026 (formulaire conservé dans la page) | À confirmer par le binôme |
| Bouton pour réessayer | [x] | 11/12/2026 (implémenté; test navigateur à faire) | À confirmer par le binôme |
| Détection de l'état en ligne ou hors ligne | [x] | 11/12/2026 (navigator.onLine et événements) | À confirmer par le binôme |
| Aucun doublon créé lorsque l'utilisateur réessaie | [x] | 11/12/2026 (clé d'idempotence et test ajouté, PHP à exécuter) | À confirmer par le binôme |

**Méthode du test (par exemple coupure du réseau dans les outils du navigateur) et résultat :**

À exécuter dans les outils développeur du navigateur : ouvrir une création de commande ou le panier, saisir les données, activer le mode hors ligne puis envoyer; vérifier le message, la conservation de la saisie et le bouton de nouvel essai. Rétablir le réseau puis réessayer et vérifier qu'une seule commande et une seule réservation de stock existent. Non exécuté dans cette séance.

**Explication en 3 lignes : pourquoi un nouvel essai peut créer un doublon et comment l'éviter :**

Si le serveur enregistre la commande mais que la réponse se perd, l'utilisateur peut penser que l'envoi a échoué et renvoyer le formulaire. Un jeton stable associé à l'envoi est stocké côté serveur; sa réutilisation renvoie la commande existante au lieu d'en créer une seconde.

---

## Étape 5 : Contrôle qualité final

- [ ] Aucun secret (mot de passe, clé, identifiant de messagerie) dans le dépôt Git (revue ciblée non exhaustive; reste à confirmer)
- [ ] Droits vérifiés sur chaque route, y compris les nouvelles (corbeille, journal, préférences)
- [x] Base SQLite recréée de zéro à partir des scripts, sans erreur (validation SQLite en mémoire)
- [ ] Parcours principaux relus par le binôme sur téléphone et sur ordinateur
- [x] Liste des fonctions non terminées, avec leur état, rédigée dans le `README` (à compléter après essais)
- [ ] (Optionnel) Tests automatisés sur les parcours critiques

**Faiblesses connues du projet, expliquées honnêtement :** Les tests PHP n'ont pas pu être lancés dans l'environnement de travail car la commande `php` n'est pas installée. Les parcours SMTP et la simulation visuelle hors ligne nécessitent une exécution locale; le parcours langue après reconnexion sur un autre navigateur et les revues mobile/ordinateur restent à faire.

---

## Étape 6 : Jalon final du niveau 3 et démonstration

- [ ] Dépôt Git propre, avec un historique de commits lisible (modifications locales non commitées)
- [x] `README` à jour (installation, lancement, comptes de démonstration; limitations à vérifier après tests)
- [x] `schema.sql` et `seed.sql` à jour (scripts exécutés avec SQLite)
- [ ] Note de recherche complète, sources incluses

**Scénario de démonstration du niveau 3 réalisé sans erreur :**

- [ ] Demander la réinitialisation d'un mot de passe et suivre le lien reçu (SMTP à configurer)
- [ ] Vérifier une adresse e-mail à l'inscription (SMTP à configurer)
- [ ] Changer le statut d'une commande et consulter son historique (code prêt, parcours à tester)
- [ ] Supprimer un élément, le retrouver dans la corbeille, puis le restaurer (code prêt, parcours à tester)
- [ ] Montrer une alerte de stock bas et suivre son lien vers la liste filtrée (code prêt, parcours à tester)
- [ ] Changer la langue et vérifier qu'elle est conservée après reconnexion (test multi-navigateur à faire)
- [ ] Consulter le journal en tant qu'administrateur et y retrouver les actions précédentes (parcours à tester)
- [ ] Simuler une perte de connexion pendant un envoi de formulaire (test navigateur à faire)

**Adresse du commit de mise en œuvre :** `432f5a7` sur la branche locale `onja`; publication en attente d'authentification GitHub.

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| Étapes 1 à 4 | Copilot SDK dans VS Code | Implémenter les fonctions manquantes de confort et robustesse du niveau 3, puis actualiser le suivi | Scripts SQL et seed exécutés en SQLite en mémoire; JavaScript du pied de page vérifié par Node; `git diff --check` sans erreur. Tests PHP non exécutables car PHP absent. | Code ajouté dans l'application, tests ciblés ajoutés, suivi rempli avec les vérifications restantes explicitement signalées. |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

L'outil d'exécution de tests VS Code n'a pas trouvé de testeur PHP configuré; la commande PHP est absente. Cela a été détecté avant d'affirmer que les parcours fonctionnaient : seuls le SQL et la syntaxe JavaScript ont pu être vérifiés ici. Le binôme doit exécuter les tests PHP avant de valider les cases fonctionnelles.

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

Un jeton d'idempotence identifie une soumission de commande, pas seulement une requête HTTP. Si la réponse réseau se perd après l'enregistrement, le nouvel essai retrouve la commande déjà liée au jeton; il ne consomme donc pas une seconde fois le stock.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 11/12/2026 | Non chronométrée | Corbeille, alertes, préférences, vérification e-mail, historique de statut et réessai idempotent implémentés; README et tests ciblés ajoutés | Exécuter les tests PHP, configurer SMTP, faire les essais navigateur et multi-navigateur, revoir les droits et le document avec le binôme | PHP non disponible dans l'environnement de cette séance; SMTP non configuré |

---

## Répartition du travail pour la partie 2

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | À répartir et valider par le binôme après revue du code généré avec aide IA |
| Membre 2 (ETU 2) | À répartir et valider par le binôme après revue du code généré avec aide IA |

---

## Bilan final du projet

**Points réussis :** …

**Difficultés principales du projet :** …

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Évolution de la façon de travailler avec l'IA entre le niveau 1 et le niveau 3 :** …

**Points à reprendre avec l'enseignant :** …
