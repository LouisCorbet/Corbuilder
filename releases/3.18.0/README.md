# CorBuilder 3.18.0 — export HTML du site

## Utilisation

1. Installer **3.18.0** dans **Apparence → Versions**, après actualisation du catalogue.
2. Ouvrir **CorBuilder → Pages et ensembles → Exporter tout le site en HTML**, ou **CorBuilder → Export HTML du site**.
3. Cliquer sur **Préparer le ZIP du site**. Laisser cet onglet ouvert : l’inventaire et les pages sont traités progressivement. **Annuler** interrompt la préparation ; une nouvelle tentative repart de zéro.
4. Consulter les avertissements puis télécharger le ZIP, le décompresser entièrement et ouvrir **index.html**. Pour un hébergement statique, déposer tous les fichiers et le dossier **assets** ensemble.

**L’export HTML d’une seule page est conservé**, aux mêmes endroits et avec un fichier HTML autonome. L’export du site utilise le même moteur de rendu, avec mutualisation des ressources dans l’archive.

## Contenu et navigation

L’inventaire comprend l’accueil, les pages et articles publiés, les contenus des autres types publics sauf les pages de pièces jointes, le blog et les archives des catégories et étiquettes publiques non vides. Les pages générées par les ensembles CorBuilder sont des pages normales et sont incluses si elles sont publiées.

La pagination et les liens d’archives supplémentaires présents dans les navigations natives sont suivis progressivement, notamment les articles sur plusieurs pages et les liens d’auteur marqués comme tels. Les liens ne sont adaptés que vers des contenus effectivement exportés. Une pagination supplémentaire indisponible est signalée et son lien reste en ligne. L’échec d’une page de l’inventaire initial arrête l’export : aucun ZIP partiel n’est proposé.

Les permaliens sans paramètres sont reproduits par des dossiers contenant **index.html**, avec liens relatifs explicites permettant aussi l’ouverture depuis le disque. Les URL à paramètres et chemins incompatibles avec les fichiers Windows utilisent un fichier de remplacement. Le dossier **assets** est réservé aux ressources ; un contenu dont l’URL utilise ce chemin reçoit également un nom de remplacement. Les alias WordPress `?p=ID` et `?page_id=ID` pointent vers le contenu exporté. Les ancres sont conservées. Les liens externes et les liens vers des documents non exportés restent en ligne.

Les images, fonds, polices, feuilles CSS et scripts de présentation accessibles sont regroupés et réutilisés dans **assets**. Les données structurées sont conservées. **export-report.json** indique la correspondance URL/fichier et tous les avertissements ; **LIRE-MOI.txt** rappelle les instructions.

## Portée et limites

L’export reprend les dernières données enregistrées. Les brouillons, pages privées, contenus protégés par mot de passe, modèles internes et pages de pièces jointes ne font pas partie de l’inventaire. Les requêtes principales des sources sont forcées sur les contenus publiés sans mot de passe, y compris dans les archives vues par un administrateur connecté. Les droits et jetons WordPress sont contrôlés pour l’inventaire et le rendu.

Les formulaires et la recherche restent visibles, mais leur envoi est désactivé. Les comptes, paiements et fonctions d’extensions nécessitant un serveur ne sont pas convertis en fonctions autonomes. Les vidéos, cartes, fichiers liés et autres ressources non intégrées peuvent nécessiter Internet. Les scripts exécutables des extensions et du contenu personnalisé restent exclus comme dans l’export unitaire. Les articles et événements sont figés au moment de l’export.

Limites explicites : 5 000 contenus et 5 000 archives de taxonomies dans l’inventaire, 10 000 adresses au total avec la pagination, 20 Mo par ressource, 100 Mo de ressources lues pendant la préparation, ZIP de 200 Mo et 65 535 fichiers maximum. L’archive utilise le format ZIP standard sans compression, pour éviter une dépendance supplémentaire. Le navigateur doit rester ouvert ; il n’y a pas de reprise persistante après fermeture. Une ressource inaccessible ou trop grosse conserve son URL en ligne et produit un avertissement.

L’export est un instantané : éviter les modifications du site pendant sa préparation. Les pages techniques, recherches, API et routes applicatives d’extensions ne sont pas parcourues comme des pages statiques.

## Reconstruction et tests

`python3 releases/3.18.0/build.py` reconstruit le ZIP du thème de manière déterministe à partir de la 3.17.1 inchangée et du patch de ce dossier. Voir [les vérifications](../../tests/3.18.0/README.md). Aucun outil de compilation ni bibliothèque ZIP n’est requis sur WordPress.
