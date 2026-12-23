# CorBuilder 3.17.0 — Export HTML d’une page

## Utilisation

Installer la version puis enregistrer les dernières modifications de la page. Le bouton **Exporter en HTML** est disponible à trois endroits :

- **CorBuilder → Pages et ensembles**, dans les actions de la page ;
- **Personnaliser → Sections des pages → [page]**, au-dessus des sections ;
- **Pages → Toutes les pages**, dans les actions de la ligne.

L’export s’ouvre dans un nouvel onglet. Cliquer sur **Préparer le fichier HTML**, consulter les éventuels avertissements, puis sur **Télécharger le fichier HTML**. Le résultat est un fichier `.html` ouvrable directement dans un navigateur. L’en-tête, les sections, le panneau et le pied de page sont conservés.

L’export reprend les données enregistrées. Les changements non enregistrés du Customizer ne sont pas inclus. Un brouillon ou une page privée peuvent être exportés par un administrateur autorisé à modifier cette page, sans changer leur statut. Les modèles internes, pages supprimées et pages protégées par mot de passe sont refusés. Un HTML téléchargé est un fichier partageable : il ne conserve pas les restrictions d’accès de WordPress.

## Contenu du fichier et limites

Les feuilles CSS, leurs imports et leurs ressources (images de fond, textures, polices), les images de contenu, les icônes SVG et les images de la visionneuse sont intégrés dans le fichier. Les scripts de présentation du thème sont conservés (menu, panneau, animations, compteurs, visionneuse…). Les scripts des extensions et les scripts exécutables ajoutés dans le contenu ne sont pas repris ; leurs fonctions nécessitent une adaptation distincte. Les données structurées JSON-LD sont conservées.

Les images adaptatives sont figées sur le fichier `src` de l’image, sans `srcset` ni variante `<picture>`. Les liens vers une autre page ou un document continuent à pointer sur le site ; les ancres de la page restent locales. Les vidéos, cartes et contenus intégrés externes nécessitent Internet. Les articles et événements sont une photographie des éléments présents à l’export et ne se mettent pas à jour.

Les formulaires et la recherche restent visibles, mais leur envoi est désactivé avec un message explicite. Les jetons et champs cachés de formulaire sont supprimés. La barre d’administration, les scripts d’extensions et les préchargements WordPress sont retirés.

Une ressource inaccessible (notamment une protection CORS sur un autre domaine) ou trop grosse conserve son adresse absolue. Un avertissement le précise avant téléchargement. Limites : 20 Mo par ressource, 100 Mo de ressources lues au total, 20 secondes par requête et 12 niveaux d’import CSS. Le HTML de la page est compté comme une ressource. L’export de tout le site et le remplacement des liens entre fichiers HTML ne font pas partie de cette version.

## Reconstruction

`python3 releases/3.17.0/build.py` reconstruit l’archive déterministe depuis le ZIP 3.16.0 inchangé et le patch lisible de ce dossier. Le patch contient notamment `inc/html-export.php` et `assets/html-export.js`. Aucun outil de compilation n’est nécessaire sur le site WordPress.

Les vérifications et leurs limites sont détaillées dans `tests/3.17.0/README.md`.
