# Charte graphique Saxia

Version de travail pour les maquettes du projet. Elle reprend le bordeaux, le rose poudré, le sac illustré et la typographie élégante du logo fourni. Les profils et parcours sont des hypothèses à valider avec des personnes utilisatrices.

## Palette

| Rôle | Couleur | Utilisation |
|---|---|---|
| Bordeaux Saxia | `#7A003C` | Navigation active, liens, boutons principaux, titres |
| Rose poudré | `#D8A1BF` | Décoration, puces, accents et surfaces non textuelles |
| Fond rosé très clair | `#FFF9FC` | Fond général |
| Surface | `#FFFFFF` | Cartes, tableaux, formulaires |
| Texte principal | `#262127` | Texte courant et titres |
| Texte secondaire | `#5F5961` | Aide, métadonnées et libellés secondaires |
| Succès | `#26734D` | État réussi, toujours accompagné d’un libellé ou d’une icône |
| Erreur | `#B42318` | Erreur et action destructive |
| Avertissement | `#B54708` | Stock bas et attention requise |
| Bordure | `#DDD4DA` | Séparation, contour de champ |

Le rose poudré ne sert pas de couleur de texte sur fond blanc : son contraste est trop faible. Les états ne sont jamais indiqués par la couleur seule.

## Contrastes calculés

Ratios calculés avec la formule de luminance relative WCAG 2.2. Pour du texte normal, le seuil AA est 4,5:1 ; pour du grand texte, 3:1.

| Texte / premier plan | Arrière-plan | Ratio | Résultat pour texte normal |
|---|---|---:|---|
| Bordeaux `#7A003C` | Blanc `#FFFFFF` | 11,09:1 | Conforme |
| Bordeaux `#7A003C` | Fond rosé `#FFF9FC` | 10,68:1 | Conforme |
| Texte principal `#262127` | Blanc `#FFFFFF` | 15,80:1 | Conforme |
| Texte secondaire `#5F5961` | Blanc `#FFFFFF` | 6,80:1 | Conforme |
| Succès `#26734D` | Blanc `#FFFFFF` | 5,77:1 | Conforme |
| Erreur `#B42318` | Blanc `#FFFFFF` | 6,57:1 | Conforme |
| Avertissement `#B54708` | Blanc `#FFFFFF` | 5,43:1 | Conforme |
| Rose poudré `#D8A1BF` | Blanc `#FFFFFF` | 2,15:1 | Non conforme pour du texte |
| Texte principal `#262127` | Rose poudré `#D8A1BF` | 7,35:1 | Conforme |

Les contrôles interactifs utilisent le bordeaux ou le texte principal. Le rose peut servir de fond décoratif avec du texte principal, jamais de texte rose pâle sur blanc.

## Typographie

- Titres de marque et accroches : Georgia, serif, avec parcimonie.
- Interface, tableaux et formulaires : `Segoe UI`, Arial, sans-serif.
- Texte courant : 16 px, interligne d’au moins 1,5.
- Titres de page : 28–32 px ; sections : 20–24 px ; métadonnées : 14 px minimum.
- Les noms de produits ou d’utilisateurs ne sont jamais affichés en capitales forcées.

## Grille, espacement et composants

- Grille bureau : 12 colonnes, contenu centré, largeur maximale de 1280 px.
- Navigation de gestion : colonne latérale d’environ 240 px, repliée sous forme de barre compacte sur petit écran.
- Espacements sur une échelle de 4 px : 4, 8, 12, 16, 24, 32 et 48 px.
- Cartes blanches, coins légèrement arrondis et bordure discrète.
- Bouton principal bordeaux/blanc ; secondaire blanc/bordeaux ; destructif rouge et confirmé explicitement.
- Champs de formulaire avec libellé visible, aide et erreur associée au champ.
- Cible interactive visée : au moins 44 × 44 px ; focus clavier visible.
- États vide, chargement, succès, erreur et désactivé prévus pour chaque écran concerné.

## Logo

Les fichiers `docs/maquettes/assets/saxia-logo-original.png` et `saxia-campagne-originale.png` conservent les visuels fournis. Les variantes SVG sont des adaptations vectorielles de maquette : logo bordeaux sur fond clair, logo clair sur fond sombre et icône compacte. Pour un usage commercial, les valider avec la personne propriétaire du logo et les remplacer par les exports officiels vectoriels s’ils existent.
