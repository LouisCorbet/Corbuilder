# CorBuilder 3.16.0

Version stable : création et duplication de pages, ensembles de pages avec variables, URL et SEO personnalisables. L’accueil conserve son routage WordPress dans l’aperçu et sur le site public.

## Installation

La version est disponible dans **Apparence → Versions**, après actualisation du catalogue. On peut aussi téléverser `corbuilder-3.16.0.zip` depuis **Apparence → Thèmes → Ajouter un thème**, puis confirmer le remplacement de CorBuilder. Fermer puis rouvrir le Customizer. Les données existantes sont conservées ; aucun réimport n’est nécessaire.

## Dupliquer une page

1. Ouvrir **CorBuilder → Pages et ensembles**.
2. Rechercher la page puis cliquer sur **Dupliquer** dans sa ligne.
3. Modifier le titre proposé (« Nom (copie) »). Laisser l’adresse vide pour obtenir une URL unique automatiquement, ou saisir une adresse libre.
4. Cliquer sur **Dupliquer et composer**. Le Customizer ouvre les sections du nouveau brouillon.
5. Enregistrer ses modifications, puis publier la nouvelle page quand elle est prête.

Le raccourci **Dupliquer cette page** est également disponible dans **Personnaliser → Sections des pages → [page]**. Enregistrer avant de quitter le Customizer : la copie utilise les dernières données enregistrées. Ce raccourci fonctionne même si la page ne figure pas parmi les 25 premiers résultats de la gestion.

La copie reprend les sections résolues, le panneau latéral, le contenu WordPress et son extrait, l’ordre, les paramètres de commentaires et de protection par mot de passe, le gabarit, l’image mise en avant et les réglages SEO CorBuilder. Les fichiers médias restent partagés. La copie est une page indépendante à la racine, en brouillon ; elle n’est ni ajoutée à un menu ni définie comme accueil. Les liens contenus dans les sections restent identiques. Les réglages SEO copiés peuvent être adaptés pour la nouvelle page.

Les liens d’ensemble, routes personnalisées, anciennes URL, verrous et métadonnées d’extensions ne sont pas copiés. La fonctionnalité existante « Créer une page → Partir de » bénéficie aussi de cette copie plus complète.

## Créer une page indépendante

1. Ouvrir **CorBuilder → Pages et ensembles → Créer une page**, ou le raccourci dans **Personnaliser → Sections des pages**.
2. Saisir le titre et vérifier l’adresse proposée. Choisir une page vide ou une page dont copier les sections. Une recherche permet de retrouver une source hors de la première liste.
3. Cliquer sur **Créer le brouillon et composer**. Le Customizer ouvre les sections de la nouvelle page.
4. Composer et enregistrer les sections, puis utiliser **Publier cette page**. La publication et la mise en brouillon sont aussi disponibles dans la gestion des pages.

Une page créée ici reste une page WordPress normale. La copie reprend les sections résolues, le panneau latéral, le contenu, l’image et les réglages SEO, sans lien avec sa source. La page n’est pas ajoutée automatiquement à un menu.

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

## Sauvegarde et reconstruction

Conserver une sauvegarde WordPress avant mise à jour. La 3.15.2 ne sait pas afficher les ensembles ni résoudre leurs URL : revenir à cette version ne désinstalle pas ces données.

`python3 releases/3.16.0/build.py` reconstruit le ZIP déterministe depuis l’archive 3.15.2 inchangée et le patch lisible de ce dossier. Le catalogue `versions.json` référence la 3.16.0 comme dernière version stable.

Voir `tests/3.16.0/README.md` pour les vérifications et leurs limites.
