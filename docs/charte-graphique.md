# Charte graphique Saxia

Cette charte reprend le thème visuel fourni dans `templete.html` : bordeaux, rose poudré, fond crème, illustration de sac et contraste entre titres élégants et interface lisible. Les maquettes, personas et parcours sont conservés dans `docs/maquettes/` et `docs/personas-parcours.md`.

## Palette

| Rôle | Couleur | Utilisation |
|---|---|---|
| Bordeaux | `#600031` | En-tête, boutons principaux, liens et éléments de marque |
| Bordeaux doux | `#7A1A47` | Libellés accentués lisibles sur fond clair |
| Rose poudré | `#DFCBD6` | Illustration et surfaces décoratives |
| Rose clair | `#F3E3EA` | Survol et fond de mise en évidence |
| Crème | `#FBF3F6` | Fond général |
| Surface | `#FFFFFF` | Cartes, tableaux et formulaires |
| Texte principal | `#351525` | Texte courant |
| Texte secondaire | `#6B5360` | Aide et métadonnées |
| Mauve | `#B0708E` | Décoration uniquement : contraste trop faible pour du petit texte sur crème |
| Champagne | `#C9A27E` | Détail décoratif de l’illustration, jamais texte |
| Succès | `#185A3A` sur `#E5F4EB` | Confirmation avec libellé explicite |
| Erreur | `#8D1C14` sur `#FDE8E6` | Erreur avec message explicite |

## Contrastes calculés

Calculs avec la formule de luminance relative WCAG 2.2. Le seuil AA est 4,5:1 pour le texte courant et 3:1 pour le grand texte. Les ratios ci-dessous ont été calculés pour les couleurs réellement utilisées dans l'interface.

| Texte / premier plan | Arrière-plan | Ratio | Résultat pour texte courant |
|---|---|---:|---|
| Bordeaux `#600031` | Crème `#FBF3F6` | 12,49:1 | Conforme |
| Crème `#FBF3F6` | Bordeaux `#600031` | 12,49:1 | Conforme |
| Bordeaux `#600031` | Rose poudré `#DFCBD6` | 8,85:1 | Conforme |
| Bordeaux doux `#7A1A47` | Crème `#FBF3F6` | 9,32:1 | Conforme |
| Texte principal `#351525` | Crème `#FBF3F6` | 14,98:1 | Conforme |
| Texte secondaire `#6B5360` | Crème `#FBF3F6` | 6,35:1 | Conforme |
| Succès `#185A3A` | Vert clair `#E5F4EB` | 7,21:1 | Conforme |
| Erreur `#8D1C14` | Rouge clair `#FDE8E6` | 7,74:1 | Conforme |

Le mauve `#B0708E` sur crème mesure 3,47:1 : il est donc réservé aux éléments décoratifs ou non textuels. Les états ne sont jamais indiqués par la couleur seule. [Source : W3C WCAG 2.2 - Contrast Minimum](https://www.w3.org/TR/WCAG22/#contrast-minimum)

## Typographie et mise en page

- Titres : Cormorant Garamond; textes et formulaires : Raleway; Georgia et system-ui sont les polices de secours si les polices web ne sont pas disponibles.
- Le texte courant est réglé à 17 px (1,0625 rem) et les titres s'adaptent à la largeur de l'écran; cette taille est un choix de lisibilité du projet, pas une valeur normative.
- Le contenu est centré dans une largeur maximale de 1120 px. Les grilles de cartes s'adaptent à l'espace disponible et les tableaux défilent horizontalement sur les petits écrans.
- Les seuils responsive de 860 px et 680 px sont des décisions d'implémentation, pas des seuils normatifs. Les menus, formulaires et tableaux ont été vérifiés à 375 px, 768 px et 1280 px; des essais sur appareils physiques restent à faire.
- Les espacements, rayons et compositions sont définis dans le style partagé des vues PHP afin d'éviter les variantes entre pages.

## Cibles et états interactifs

Les boutons et champs ont une hauteur minimale de 48 px; les liens de navigation, la pagination et les liens de pied de page ont une cible minimale de 44 px. La cible de 44 × 44 pixels CSS reprend le critère amélioré WCAG 2.2 Target Size (Enhanced), niveau AAA; le niveau AA prévoit un seuil distinct de 24 px sous conditions. Les dimensions appliquées dépassent donc le seuil AA applicable et visent le critère AAA. [Source : W3C - Target Size Enhanced](https://www.w3.org/WAI/WCAG22/Understanding/target-size-enhanced.html)

Le focus clavier est visible, la navigation mobile dispose d'un bouton de menu avec son état annoncé, et les animations sont réduites si le système le demande. Les états de succès, d'erreur, de chargement, de liste vide et d'accès interdit sont accompagnés de texte.

## Ton des messages

Le ton est accueillant, clair et direct, avec le tutoiement utilisé dans la vitrine. Les confirmations indiquent ce qui vient d'être fait; les erreurs expliquent le problème et, lorsque possible, la prochaine action. Aucun état ne repose uniquement sur une couleur.

## Logo et sources de conception

Le logo est représenté par un pictogramme de sac construit en CSS et le nom Saxia. Les visuels originaux et leurs adaptations de maquette restent dans `docs/maquettes/assets/`. Pour un usage commercial, les exports doivent être validés par la personne propriétaire du logo. Le prototype `templete.html` sert de référence visuelle; son JavaScript en mémoire, ses mots de passe de démonstration et ses données ne sont pas repris dans l'application.

Les personas sont des hypothèses et non des résultats de recherche. Le protocole de test est dans `docs/maquettes/test-utilisateur.md`; les essais auprès d'au moins deux personnes ainsi que les vérifications réelles sur navigateur restent à effectuer.
