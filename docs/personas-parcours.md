# Personas et parcours Saxia

Les profils ci-dessous sont des hypothèses de conception, pas des résultats d’entretiens. Les tester et les corriger avec les personnes utilisatrices avant de les considérer comme représentatifs.

## Persona vendeuse — Miora (hypothèse)

**Contexte :** gère une petite boutique, reçoit les demandes par Facebook et WhatsApp et saisit certaines commandes elle-même.

**Objectifs**
- retrouver rapidement une cliente et son historique de commandes ;
- connaître les produits disponibles sans recompter manuellement le stock ;
- créer une commande à partir d’une conversation ;
- mettre à jour le paiement et la livraison sans perdre le suivi.

**Contraintes et besoins**
- travaille par sessions courtes et peut utiliser un téléphone ;
- doit saisir les informations sans friction et repérer les erreurs ;
- ne doit voir les actions d’administration que si son rôle les permet.

**Critères de réussite à valider**
- retrouve un sac par nom ou catégorie ;
- comprend si une commande est en attente, préparée ou livrée ;
- repère immédiatement un stock faible ;
- peut annuler une action risquée avant confirmation.

## Persona cliente — Aina (hypothèse)

**Contexte :** découvre les sacs depuis une page sociale et consulte le catalogue sur mobile avant de commander.

**Objectifs**
- voir les modèles, prix et disponibilités ;
- créer un compte simplement ;
- passer une commande ;
- suivre uniquement ses propres commandes et leur statut.

**Contraintes et besoins**
- peut arriver sur le catalogue sans être connectée ;
- doit comprendre que le paiement est confirmé par la vendeuse hors ligne ;
- a besoin d’un retour visible après chaque action.

**Critères de réussite à valider**
- trouve un sac et comprend son prix et son stock ;
- termine l’inscription sans ambiguïté ;
- retrouve ses commandes depuis son espace ;
- ne peut ni voir ni modifier les commandes d’une autre cliente.

## Parcours vendeuse : enregistrer une commande

1. Se connecter avec son compte vendeuse.
2. Consulter le tableau de bord et repérer le stock disponible.
3. Ouvrir « Commandes » puis « Créer une commande ».
4. Choisir la cliente ou en créer une si elle n’existe pas.
5. Ajouter un ou plusieurs sacs et vérifier les quantités.
6. Valider : la commande apparaît en attente et le stock est réservé.
7. Mettre à jour le paiement et le statut après confirmation.
8. En cas d’annulation avant livraison, vérifier le retour du stock.

**Points à tester :** retrouver une cliente, éviter une quantité supérieure au stock, comprendre si l’action a réussi et corriger une erreur.

## Parcours cliente : commander et suivre

1. Arriver sur le catalogue public.
2. Rechercher un sac ou filtrer par catégorie.
3. Ouvrir une fiche et vérifier le prix et la disponibilité.
4. Se connecter ou créer un compte cliente.
5. Choisir les articles et soumettre la commande.
6. Lire le message indiquant que la vendeuse confirmera le paiement.
7. Revenir dans « Mes commandes » pour suivre le statut.

**Points à tester :** compréhension du paiement hors ligne, visibilité du statut, usage mobile et confiance au moment de l’inscription.

## Décisions de navigation des maquettes

- Le catalogue reste public.
- Le menu de gestion et le tableau de bord sont réservés à la vendeuse et à l’admin.
- La cliente voit « Catalogue », « Mes commandes » et « Mon profil ».
- L’admin voit en plus le journal d’audit.
- Les contrôles côté serveur restent obligatoires ; masquer une entrée de menu ne constitue pas un contrôle d’accès.
