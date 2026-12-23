# CorBuilder 3.16.0-beta.2

Base : archive 3.15.2, sans reprise de l’interface V4. Les archives stables et le catalogue stable restent inchangés.

## Correctif de cette bêta

L’aperçu de l’accueil et la navigation publique à la racine restent gérés par WordPress. La recherche d’une page d’ensemble ignore les chemins vides, y compris pour les anciennes URL : WordPress ignore un `meta_value` vide et pouvait ainsi retourner une page d’ensemble arbitraire.

Installation depuis la 3.16 bêta : téléverser `corbuilder-3.16.0-beta.2.zip` dans **Apparence → Thèmes → Ajouter un thème**, puis confirmer le remplacement de CorBuilder. Aucun import ni recréation de contenu n’est nécessaire. Fermer puis rouvrir le Customizer après l’installation.

L’archive est reconstruite depuis la 3.15.2 et le patch lisible de ce dossier. Par rapport à la bêta 1, seuls le garde du routage, la version dans `functions.php` et `style.css`, et l’historique changent. La V4 et le catalogue stable du dépôt ne sont pas modifiés.

## Créer une page indépendante

1. Ouvrir **CorBuilder → Pages et ensembles → Créer une page**, ou le raccourci dans **Personnaliser → Sections des pages**.
2. Saisir le titre et vérifier l’adresse proposée. Choisir une page vide ou une page dont copier les sections. Une recherche permet de retrouver une source hors de la première liste.
3. Cliquer sur **Créer le brouillon et composer**. Le Customizer ouvre les sections de la nouvelle page.
4. Composer et enregistrer les sections, puis utiliser **Publier cette page**. La publication et la mise en brouillon sont aussi disponibles dans la gestion des pages.

Une page créée ici reste une page WordPress normale. La copie reprend les sections résolues et le panneau latéral, sans lien avec sa source. La page n’est pas ajoutée automatiquement à un menu.

## Créer un ensemble

1. Cliquer sur **Créer un ensemble**, donner un nom interne et définir les variables.
2. Chaque variable possède un nom technique unique, un libellé, un type, une valeur par défaut et une option obligatoire. Types : texte, fragment d’URL, texte enrichi HTML, image de la médiathèque.
3. Définir les règles de titre, d’URL, de titre SEO et de description. Exemple : `/rencontres-{{ville_slug}}/`, `Rencontres à {{ville}}`. Les chemins imbriqués sont acceptés, par exemple `/{{departement_slug}}/{{ville_slug}}/`. Le domaine reste celui du site.
4. Enregistrer, puis ajouter une première ligne de données. Le slug est un champ explicite ; CorBuilder le normalise pour les URL.
5. Ouvrir **Composer le modèle**. Les sections habituelles et leurs champs sont disponibles. Les champs compatibles proposent un sélecteur de variables ; on peut aussi saisir `{{ville}}`. Une image variable doit utiliser une variable de type image.
6. Pour masquer une section lorsque sa donnée est vide, renseigner **Afficher si la variable est renseignée** avec son nom technique, sans accolades.
7. Le sélecteur de ligne permet de changer les données de l’aperçu. La recherche retourne 25 résultats maximum ; affiner pour retrouver une ligne parmi des milliers.
8. Enregistrer dans le Customizer. **Le bouton natif du Customizer enregistre seulement le modèle de travail pour cet ensemble. Il ne modifie pas les pages publiques de l’ensemble.**
9. Revenir à la gestion de l’ensemble. **Vérifier les URL et données** n’écrit aucune page publique. Les URL prévues et les erreurs apparaissent aussi dans le tableau.
10. **Appliquer le modèle** copie le modèle de travail vers le modèle utilisé publiquement, met à jour les données des lignes choisies et crée les nouvelles pages en brouillon. Le statut des pages existantes est conservé.
11. **Publier** publie les lignes choisies et applique les changements. **Mettre en brouillon** retire les lignes choisies de la publication. Sans sélection, les actions portent sur toutes les lignes.

Les sections du modèle sont partagées par toutes les pages encore liées, même si seules certaines lignes sont sélectionnées pour l’application des données. Changer les variables utilisées par un modèle exige de vérifier les données de toutes les pages concernées. Les remplacements individuels d’URL, titre et SEO se trouvent dans le formulaire d’une ligne.

## Importer les données

- Télécharger **Exemple CSV** pour obtenir les colonnes attendues.
- La colonne `id` est obligatoire pour un CSV : elle identifie durablement une ligne. Un import ultérieur avec le même `id` met à jour cette ligne, sans créer une autre page. Les identifiants sont propres à chaque ensemble.
- Choisir le séparateur, associer les colonnes aux variables ou aux remplacements, puis vérifier l’aperçu avant d’importer. UTF-8, BOM UTF-8, guillemets, points-virgules et retours à la ligne dans les cellules sont pris en charge par le parseur PHP.
- L’import enregistre des données de travail. Utiliser ensuite la vérification et l’application/publication pour changer les pages.
- Les lignes absentes du CSV sont conservées. Limites : 4 Mo et 10 000 lignes par import, 50 variables par ensemble.
- Pour une image dans un CSV, indiquer son identifiant dans la médiathèque de ce site. Le bouton Médiathèque du formulaire d’une ligne évite de saisir cet identifiant manuellement.

L’export JSON d’un ensemble contient les règles, les sections et les données de travail. Depuis la liste générale, son import crée un **nouvel ensemble**, sans publier de pages et sans réutiliser les identifiants de pages du site source. Depuis un ensemble existant, **Importer JSON** permet de remplacer explicitement ses réglages et son modèle de travail, et de mettre à jour ses lignes par identifiant. Les lignes absentes du fichier restent conservées ; les pages publiques attendent l’application des changements. Les médias ne sont pas inclus dans ce JSON : pour changer de site avec les images, utiliser **Apparence → Export / import** et l’archive complète. Cet import complet conserve son comportement antérieur : il remplace le contenu du site de destination.

## URL, publication et maintenance

Les pages sont de vrais contenus WordPress. Leurs sections ne sont pas dupliquées : CorBuilder lit le modèle publié et les valeurs publiées de la page. Les URL personnalisées sont résolues vers ces pages et deviennent leurs liens canoniques. Les pages publiques indexables entrent dans le sitemap WordPress ; brouillons et modèles privés n’y entrent pas. L’option noindex retire les pages concernées du sitemap après application.

Les permaliens personnalisés doivent être activés dans WordPress pour appliquer un ensemble. Les URL vides, chemins réservés, variables inconnues et collisions détectées avec des contenus existants bloquent les lignes concernées. Prévoir des chemins qui ne chevauchent pas les routes d’extensions ajoutées ultérieurement.

Une URL modifiée après application conserve l’ancienne adresse comme redirection 301 vers la page actuelle. Les redirections pointent vers l’adresse actuelle, sans chaîne. Les anciennes adresses restent réservées tant que la page reste active.

Les traitements enregistrent leur progression. Après une coupure, rouvrir l’ensemble et utiliser **Reprendre**. **Annuler** arrête les prochains lots : les changements déjà appliqués restent effectifs. Les lignes en erreur sont ignorées et recensées. Les modifications de données et de réglages de l’ensemble sont bloquées pendant un traitement actif.

**Détacher** fige les sections résolues dans une page indépendante et conserve son URL. Elle réapparaît dans « Sections des pages ». Supprimer un ensemble offre le choix de détacher ses pages ou de les mettre à la corbeille ; cette opération se fait également par lots.

La sauvegarde WordPress reste nécessaire avant l’installation d’une bêta. Revenir à la 3.15.2 conserve les données stockées, mais cette ancienne version ne sait pas afficher les modèles ni résoudre leurs URL : ne pas considérer ce retour comme une désinstallation de la fonctionnalité. Les extensions de cache doivent être vérifiées sur le site réel ; un événement `corbuilder_series_page_updated` est disponible pour leur intégration.

## Reconstruire le ZIP

Depuis la racine du dépôt :

```sh
python3 releases/3.16.0-beta.2/build.py
```

Le script vérifie l’archive 3.15.2, applique `theme.patch`, produit un ZIP déterministe et son fichier d’empreinte. Aucun paquet supplémentaire n’est requis sur le site WordPress.
