# Régressions 3.9.0

Extraire l’archive, créer le dossier de fixtures puis lancer depuis la racine du dépôt :

```sh
mkdir -p /tmp/corbuilder-390-fixtures
php tests/3.9.0/regression.php /path/to/corbuilder /tmp/corbuilder-390-fixtures
php tests/3.5.0/typography.php /path/to/corbuilder /tmp/corbuilder-390-fixtures
NODE_PATH=/path/to/node_modules CHROMIUM_EXECUTABLE_PATH=/path/to/chromium node tests/3.9.0/browser.cjs /path/to/corbuilder /tmp/corbuilder-390-fixtures
NODE_PATH=/path/to/node_modules CHROMIUM_EXECUTABLE_PATH=/path/to/chromium node tests/3.9.0/customizer.cjs /path/to/corbuilder /tmp/corbuilder-390-fixtures
NODE_PATH=/path/to/node_modules CHROMIUM_EXECUTABLE_PATH=/path/to/chromium node tests/3.8.0/browser.cjs /path/to/corbuilder /tmp/corbuilder-390-fixtures
NODE_PATH=/path/to/node_modules CHROMIUM_EXECUTABLE_PATH=/path/to/chromium node tests/3.8.0/customizer.cjs /path/to/corbuilder /tmp/corbuilder-390-fixtures
NODE_PATH=/path/to/node_modules CHROMIUM_EXECUTABLE_PATH=/path/to/chromium node tests/3.7.0/browser.cjs /path/to/corbuilder /tmp/corbuilder-390-fixtures
NODE_PATH=/path/to/node_modules CHROMIUM_EXECUTABLE_PATH=/path/to/chromium node tests/3.6.0/browser.cjs /path/to/corbuilder /tmp/corbuilder-390-fixtures
```

PHP avec ctype et mbstring, Node avec Playwright et jQuery, Chromium ou Chromium Headless Shell.

Résultats : **446 contrôles PHP**, dont 72 nouveaux, plus **79 contrôles de typographie** ; **96 nouveaux contrôles navigateur**, plus **136 précédents** ; deux scénarios Customizer (3.8.0 et 3.9.0) ; syntaxe des **78 fichiers PHP** et de `customizer.js` vérifiée.

Les nouveaux contrôles couvrent la présence des champs d’image récursifs, les schémas idempotents, la sauvegarde imbriquée des tailles, les valeurs inconnues, la compatibilité des images existantes et la coexistence taille/animation. Le navigateur mesure les proportions réelles sur ordinateur/mobile dans Image + texte, l’équipe, la galerie et la bande défilante. Les panneaux sont vérifiés dans les deux sens : épaisseur/couleur, direction des ombres, pleine hauteur, absence d’interception des clics et maintien du niveau de superposition du volet mobile. Le masque inverse et l’application globale sur les fonds fusionnés sont contrôlés. Le Customizer vérifie la sauvegarde séparée des tailles, le masquage du réglage sur une image de fond, la conservation du choix au changement de disposition, la courbe inversée et les champs conditionnels de séparation du panneau.

Environnement WordPress simulé ; le site réel et ses plugins ne sont pas inclus. Aucun contrôle d’installation sur le site client n’a été effectué.
