# Corbuilder : dossier des versions

## CorBuilder 3.16.0-beta.3 — duplication de pages

La 3.16.0-beta.2 corrigée a été rétablie sur `main`. La bêta 3 ajoute **Dupliquer** dans **CorBuilder → Pages et ensembles**, ainsi que **Dupliquer cette page** dans le Customizer. La copie est un brouillon indépendant avec titre et URL modifiables, sections, panneau, contenu, image et réglages SEO conservés.

- [Archive installable](corbuilder-3.16.0-beta.3.zip)
- [Utilisation et reconstruction](releases/3.16.0-beta.3/README.md)
- [Vérifications](tests/3.16.0-beta.3/README.md)

Ce dossier est un petit « serveur de versions » statique : rien à installer, juste des fichiers servis en HTTPS.
Le menu **Versions** du thème Corbuilder (Apparence → Versions, réservé aux administrateurs) lit `versions.json`,
affiche les versions disponibles et installe celle qu'on choisit, en remplaçant la version actuelle.

Le menu **Apparence → Versions** est inclus dans les archives récentes du thème. Une première installation manuelle du ZIP permet ensuite de recevoir les versions de ce dossier.

## Correctif 3.16 bêta 2 — aperçu de l’accueil

`corbuilder-3.16.0-beta.2.zip` corrige le routage de la 3.16 bêta : l’URL racine n’est plus capturée par une page d’ensemble. L’accueil garde sa page dans l’aperçu du Customizer et sur le site public. Installation par téléversement et remplacement du thème ; aucun réimport de contenu nécessaire.

Cette archive conserve les fonctionnalités de la 3.16 bêta 1. Elle est publiée séparément : le catalogue stable et les archives existantes restent inchangés. [Guide et construction reproductible](releases/3.16.0-beta.2/README.md) · [Tests et limites](tests/3.16.0-beta.2/README.md).

## V4 bêta — CorBuilder Studio

La préversion **4.0.0-beta.1** est disponible dans `corbuilder-4.0.0-beta.1.zip`.
Elle part de la 3.15.2 et ajoute un écran **CorBuilder** dans l’administration WordPress pour composer les sections des pages.

- Liste des sections, catalogue illustré avec recherche, ajout, duplication, montée/descente et suppression.
- Édition par catégories : Contenu, Disposition, Apparence et Animations, avec les champs conditionnels et les éléments imbriqués existants.
- Interface React via `wp-element`, API REST via `wp-api-fetch` et médiathèque native. Aucun paquet JavaScript supplémentaire à installer sur le site.
- Un seul moteur de champs (`assets/section-fields.js`) et les mêmes schémas PHP pour Studio et le Customizer. Studio possède son propre conteneur et ses styles isolés ; il ne transforme pas les écrans WordPress par manipulation du DOM.
- Données enregistrées dans les mêmes `theme_mods`, après validation par les fonctions existantes du thème. Les enregistrements s’appliquent directement au site ; le lien « Voir la page » affiche la dernière version enregistrée, sans aperçu des changements locaux.
- Contrôle des permissions sur chaque route, authentification REST native par nonce, rejet des requêtes invalides et détection optimiste d’une version enregistrée différente de celle chargée. Les erreurs conservent les saisies locales.

**Installation :** télécharger le ZIP, puis utiliser **Apparence → Thèmes → Ajouter un thème → Téléverser un thème**, sélectionner le ZIP et confirmer le remplacement de CorBuilder. Ouvrir ensuite **CorBuilder** dans le menu WordPress. Le thème ne migre pas les données vers un autre format. Revenir à la 3.15.2 reste possible avec son ZIP et les mêmes réglages.

Cette bêta est volontaire : `versions.json` et les archives stables restent inchangés. Le générateur stable ignore les noms de préversion. Le sélecteur Versions des anciens thèmes n’accepte que les numéros `x.y.z` ; la première installation de la bêta se fait donc par téléversement du ZIP.

**Périmètre de cette première bêta :** les sections des pages existantes listées par CorBuilder (jusqu’à 40 pages avec la configuration actuelle). Les réglages globaux, panneaux latéraux, modèles/corps d’articles et réglages SEO restent dans le Customizer, accessible depuis Studio. Les comptes « Éditeur de contenu » conservent leur interface et leurs restrictions existantes. Studio ne publie pas les pages en brouillon.

Les tests et leurs limites sont documentés dans [`tests/4.0.0-beta.1/README.md`](tests/4.0.0-beta.1/README.md).

## Contenu

```
corbuilder-versions/
  versions.json            liste des versions (généré, ne pas modifier à la main)
  build-versions.sh        script qui génère versions.json
  corbuilder-2.3.2.zip     une version du thème par fichier, nommée corbuilder-x.y.z.zip
  corbuilder-2.4.0.zip
  notes/2.4.0.txt          notes de version, facultatives (une note par ligne)
  .nojekyll                fichier vide, utile seulement pour GitHub Pages
```

Tout est en liens **relatifs** : on peut copier le dossier sur un autre serveur sans rien modifier dedans.
Il suffit ensuite de changer l'adresse du `versions.json` dans les réglages du menu Versions de chaque site.

## Fonctionnement

1. Le site télécharge `versions.json` (mis en cache quelques heures, bouton « Actualiser »).
2. Pour chaque version, il construit l'adresse du zip à partir de celle du `versions.json` et du champ `file`.
3. Au clic sur « Installer », il télécharge le zip et calcule son empreinte SHA-256. Si elle ne correspond pas à
   `sha256` dans `versions.json`, l'installation s'arrête avant de toucher au thème.
4. Si tout correspond, le thème est remplacé par celui du zip (le zip doit contenir un dossier `corbuilder/`).

L'empreinte détecte un fichier corrompu ou remplacé. Elle ne protège pas contre quelqu'un qui contrôle aussi
`versions.json` : il peut changer le lien et l'empreinte en même temps. Il faut donc protéger l'endroit où
est hébergé le dossier (compte GitHub avec double authentification, accès SSH au serveur, etc.).

## Format de versions.json

```json
{
  "name": "Corbuilder",
  "versions": [
    {
      "version": "2.4.0",
      "file": "corbuilder-2.4.0.zip",
      "sha256": "…64 caractères…",
      "date": "2026-10-17",
      "notes": ["Première note", "Deuxième note"]
    }
  ]
}
```

Versions de la plus récente à la plus ancienne. `notes` peut être vide.

## Sortir une nouvelle version

1. **Préparer le thème** : passer le numéro à la nouvelle version dans `style.css` (`Version:`) et `functions.php`
   (`CORBUILDER_VERSION`), et ajouter l'entrée dans `inc/changelog.php`.
2. **Fabriquer le zip** : le zip doit contenir un seul dossier racine `corbuilder/`, nommé exactement ainsi :
   `zip -r corbuilder-2.5.0.zip corbuilder`
   Le nom du fichier suit toujours le format `corbuilder-x.y.z.zip` (points, pas de tirets bas).
3. **Copier le zip** dans ce dossier.
4. **Notes (facultatif)** : créer `notes/2.5.0.txt`, une note par ligne.
5. **Régénérer la liste** : `bash build-versions.sh`
   Le script lit tous les `corbuilder-x.y.z.zip`, recalcule les empreintes et réécrit `versions.json`.
6. **Publier** : envoyer `versions.json`, le nouveau zip et les notes sur l'hébergement (voir plus bas).
7. **Vérifier** : ouvrir l'adresse du `versions.json` dans un navigateur, puis cliquer sur « Actualiser »
   dans le menu Versions d'un site : la nouvelle version doit apparaître.

Ne jamais modifier un zip déjà publié : si une correction est nécessaire, sortir une nouvelle version
(2.5.1). Sinon l'empreinte ne correspond plus.

Retirer une version : supprimer son zip du dossier et relancer `bash build-versions.sh`.

## Publier sur GitHub Pages

Une fois :
1. Créer un dépôt public `Corbuilder` sur github.com.
2. Y envoyer tout le contenu du dossier (« Add file » → « Upload files », ou `git push`).
3. Dépôt → Settings → Pages → « Deploy from a branch », branche `main`, dossier `/ (root)` → Save.
4. Après une ou deux minutes, le dossier est servi à `https://TON-COMPTE.github.io/Corbuilder/`,
   donc la liste est à `https://TON-COMPTE.github.io/Corbuilder/versions.json`.

À chaque version : renvoyer le nouveau zip, `versions.json` et les notes dans le dépôt, puis attendre une à deux minutes.

Le dépôt étant public, les zips sont téléchargeables par tout le monde.

## Publier sur un serveur à soi (Caddy, nginx…)

Copier le dossier dans un répertoire servi en statique en HTTPS, par exemple avec Caddy :

```
versions.louiscorbet.fr {
    root * /srv/corbuilder-versions
    file_server
}
```

Le menu Versions n'y voit aucune différence : seule l'adresse du `versions.json` change.

## Dépannage

- **« Aucun fichier corbuilder-x.y.z.zip trouvé »** : le script se lance depuis ce dossier et ne reconnaît que
  les noms au format `corbuilder-2.5.0.zip`.
- **Empreinte refusée à l'installation** : le zip publié n'est pas celui dont `versions.json` a été calculé.
  Relancer le script après avoir mis le bon zip, et republier les deux.
- **La liste n'est pas à jour sur un site** : bouton « Actualiser » (la liste est gardée en cache).
- **Installation impossible** : WordPress doit pouvoir écrire dans le dossier des thèmes (droits du dossier
  `wp-content/themes`, constante `DISALLOW_FILE_MODS`, volume Docker en lecture seule).
- **Retour à une ancienne version** : le thème est remplacé, mais les réglages enregistrés ne reviennent pas en
  arrière (par exemple les couleurs converties vers la palette en 2.4.0). Exporter les réglages avant (Corbuilder
  → Exporter) pour pouvoir les réimporter.


## Version 3.4.0

- Un H3 isolé dans le plan du document devient un paragraphe sans changement de présentation. Les H3 frères sont les H3 placés sous le même H2, ou sous le même H1 en l’absence de H2. Les ajouts/suppressions en direct sont pris en compte ; les textes enregistrés restent inchangés.
- Image + texte : dispositions gauche, droite, haut et bas ; en haut/bas l’image couvre la largeur du contenu.
- Panneau latéral : fond sur toute la colonne, contenu toujours fixe sur ordinateur et volet défilable sur mobile.
- Identité → Style → Fusionner avec la section précédente : un seul fond pour les sections consécutives, basé sur la première section. Les séparateurs internes disparaissent ; le dernier séparateur termine le groupe. Décocher restaure le fond individuel enregistré. Sur la première section, la case n’a pas d’effet.
- Identité → Boutons : listes « avant le contenu » et « fin de section », ajout/suppression/duplication/ordre/alignement, jusqu’à 100 boutons par liste. Les actions principales se placent après l’introduction et les chips, avant les éléments de contenu ; dans les sections sans introduction, elles précèdent le contenu. Les boutons des cartes restent des éléments de leurs cartes.

Les boutons des anciennes versions sont repris automatiquement, y compris les liens dynamiques des articles et les icônes. Une liste volontairement vidée ne réaffiche pas les anciens boutons. Les anciens exports de site restent utilisables. Un retour vers une version antérieure du thème nécessite la restauration des réglages sauvegardés avant mise à jour si les listes ont été enregistrées.

Les tests de régression de la version se trouvent dans `tests/3.4.0/` ; ils se lancent sur le thème extrait du ZIP, avec un petit environnement WordPress simulé. Ils ne remplacent pas un contrôle sur un vrai site WordPress avant mise en production.

## Version 3.5.0 : polices par type de texte

Dans **Personnaliser → Style → Polices et animation**, les anciens styles globaux sont remplacés par quatre sélecteurs : **H1**, **H2**, **H3** et **Paragraphes et texte courant**. Chaque choix se prévisualise sur le site et s’enregistre séparément.

Dix familles sont proposées : Système, Poppins, Playfair Display, Arial, Verdana, Trebuchet MS, Georgia, Times New Roman, Courier New et Impact. Poppins et Playfair Display sont incluses dans le thème (licences OFL dans leurs dossiers de polices), sans appel à un service externe. Les autres familles utilisent les polices disponibles sur l’appareil, avec une famille de secours.

Les sites et exports antérieurs reprennent automatiquement leurs polices : Classique = système partout ; Moderne = Poppins partout ; Éditorial = Playfair Display dans les titres et système dans le texte ; Éditorial + Moderne = Playfair Display pour H1/H2 et Poppins pour H3/texte. L’ancien identifiant de style reste utilisé en interne pour préserver les tailles et décorations, mais n’est plus proposé dans l’interface.

Les H3 transformés en paragraphes gardent la police H3. Les titres fusionnés et les textes animés automatiques suivent leur niveau lorsqu’une nouvelle police est choisie. Les variantes de police explicitement définies dans Image Head restent prioritaires. Les exceptions d’anciens styles (certaines citations ou certains sous-titres) sont conservées jusqu’au premier choix de police pour le niveau concerné. Le choix du texte courant sert également de police de base aux menus, boutons et champs.

Les tests propres à cette version se trouvent dans `tests/3.5.0/`.

## Version 3.6.0

- **Image Head → Identité → Texte** : choix visuels gauche, centré, droite. Sélectionner un choix aligne ensemble titres, texte, chips et listes de boutons ; leurs alignements restent modifiables séparément dans Identité → Boutons. Ces réglages concernent le bandeau des pages, pas la barre du logo et du menu.
- **Identité → Style → Texture par-dessus le fond** : six motifs avec aperçu et une option sans texture. Couleur dans la palette, opacité 0–100 %, motif 16–128 px. Les textures sont locales, décoratives et n’interceptent pas les clics. Dans un groupe de fonds fusionnés, la texture de la première section couvre tout le groupe.
- **Chaque champ bouton des sections/cartes**, y compris les deux listes d’Identité : icône de la bibliothèque ou de la médiathèque et choix de sa position avant/après le texte. Les anciennes icônes restent après le texte. Les restrictions de l’éditeur de contenu sont conservées ; les réglages de style et d’icône restent réservés à l’administrateur.
- **Variante du bouton → Inversion par défaut** : inversion dès le repos des couleurs calculées dans le contexte réel du bouton. Pour un bouton contour, remplissage avec un texte contrasté. Le choix du survol reste indépendant. Une présentation de secours existe sans JavaScript pour les contextes standards ; le calcul exact des couleurs de contexte et les boutons dynamiques utilisent le script du thème.

La 3.6.0 conserve les réglages des versions précédentes ; aucune texture ni inversion n’est activée automatiquement. Tests de cette version dans `tests/3.6.0/`.


## Version 3.7.0 : boutons, images et cartes

Chaque bouton propose quatre variantes **Selon le thème / Plein / Contour / Texte uniquement**, puis un réglage indépendant **Couleur** : Par défaut, Principale, Secondaire, Accent, Fond clair, Fond sombre, Blanc, Noir. L’inversion devient une case séparée. Les boutons existants conservent leur aspect et leurs icônes ; les anciens exports restent lisibles.

Chaque champ d’image de contenu dispose d’un choix d’animation au défilement : Aucune (par défaut), Carte 3D, Rotation légère, Avancée, Recul. Dans les galeries et les listes automatiques d’articles, le choix s’applique aux vignettes du groupe. Les cartes ont ce choix lorsque l’image est sur le bord ; les images de fond conservent leurs réglages dédiés. Les effets suivent le scroll dans les deux sens et respectent la préférence de réduction des animations du visiteur.

Dans le Style de chaque carte, **Couleur de fond de la carte** est toujours disponible, indépendamment de **Couleur par-dessus l’image** et de son opacité. Le texte devient clair sur un fond sombre ; sans choix explicite, l’ancien rendu est conservé.

Les quatre dispositions d’Appel à l’action se choisissent par vignettes. Image Head centre le bloc de titre lui-même. En alignement Centré, le titre et le sous-titre sont empilés pour garder le titre au centre ; les variantes texte + image centrent le texte dans leur colonne.

Tests et commandes dans `tests/3.7.0/README.md`.


## Version 3.8.0 : style de chaque titre et sous-titre

Dans **Identité → Texte**, chaque section propose **Style du titre** et **Style du sous-titre**. Les mêmes menus sont disponibles dans chaque carte. La police, la taille et la couleur se choisissent indépendamment pour chaque texte.

- Police : Selon le thème, Système, Poppins, Playfair Display, Arial, Verdana, Trebuchet MS, Georgia, Times New Roman, Courier New, Impact. Les deux polices web sont incluses et ne sont téléchargées par le navigateur que si elles sont utilisées.
- Taille : Selon le thème, Petite, Moyenne, Grande, Très grande ou Personnalisée (10 à 160 px). Les quatre préréglages sont adaptatifs ; une valeur en pixels reste fixe.
- Couleur : Selon le thème, cinq couleurs de la palette, Blanc ou Noir.

Les titres regroupés gardent deux styles indépendants ; la conversion d’un H3 isolé en paragraphe conserve les attributs locaux. Les cartes d’articles automatiques ont un réglage commun **Style des titres des articles**, indépendant du titre de section. Les intertitres des paragraphes, titres des documents et noms/postes de l’équipe possèdent aussi leurs réglages. Le titre automatique de l’en-tête d’article est personnalisable.

Image Head conserve ses anciens préréglages (y compris les graisses) et reçoit les choix supplémentaires de famille et de taille. « Comme le titre » suit également une nouvelle famille choisie localement. Les réglages laissés sur « Selon le thème » ne changent pas les pages existantes. Les éditeurs de contenu gardent leurs permissions existantes ; les réglages de style sont réservés aux administrateurs.

Commandes et couverture de validation dans `tests/3.8.0/README.md`.

## Version 3.9.0 : tailles des images et séparations

Chaque image de contenu propose **Taille de l’image : Petite, Moyenne, Grande** à côté de son animation. Petite occupe 50 % de son emplacement, Moyenne 75 %, Grande garde le rendu actuel. Les images réduites sont centrées et leur emplacement dans la mise en page reste stable. Dans la bande défilante, la hauteur est réduite dans les mêmes proportions. La taille est indépendante de la résolution WordPress et de l’animation au scroll.

Le choix existe sur Image + texte, l’image latérale d’Image Head, les images de cartes et listes sur un bord, l’équipe, les grilles, les galeries, les bandes défilantes et les images d’articles, y compris les miniatures du panneau latéral. Pour une galerie ou une liste automatique d’articles, il s’applique aux vignettes du groupe. Les images de fond et les icônes gardent leurs réglages dédiés.

Dans **Panneau latéral → Style → Séparation avec la page**, choisir **Aucune**, **Ombre côté panneau**, **Ombre côté page** ou **Ligne**. La ligne utilise une couleur de la palette (blanc et noir inclus) et une épaisseur de 1 à 12 px. La séparation suit le bord commun à la page et au panneau, à gauche comme à droite, sur toute sa hauteur. Sur mobile, elle accompagne le volet ; les contrôles du volet restent accessibles. Aucune séparation supplémentaire n’est activée sur les configurations existantes.

**Courbe inversée** complète les séparateurs par section et le choix global. Elle inverse le creux de la courbe existante et reste compatible avec les fonds fusionnés.

Validation et commandes dans `tests/3.9.0/README.md`.
