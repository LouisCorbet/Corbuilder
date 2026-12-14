# Régressions 3.6.0

Après extraction de `corbuilder-3.6.0.zip`, depuis la racine du dépôt :

```sh
mkdir -p /tmp/corbuilder-360-fixtures
php tests/3.6.0/regression.php /path/to/corbuilder /tmp/corbuilder-360-fixtures
```

Résultats : **50 contrôles précédents + 35 nouveaux contrôles PHP**. Les tests utilisent les fonctions réelles du thème avec un environnement WordPress simulé : schémas de réglages, aperçus de textures/alignements, sauvegarde des icônes dans les listes d’Identité, position des icônes, variante inversée, import des images, textures et fonds fusionnés. Le harnais 3.4.0 charge conditionnellement le nouveau module des textures lorsqu’il est présent.

Pour le navigateur, installer Playwright, Chromium et jQuery dans un dossier temporaire :

```sh
npm install --prefix /tmp/corbuilder-browser playwright jquery
/tmp/corbuilder-browser/node_modules/.bin/playwright install chromium
NODE_PATH=/tmp/corbuilder-browser/node_modules node tests/3.6.0/browser.cjs /path/to/corbuilder /tmp/corbuilder-360-fixtures
NODE_PATH=/tmp/corbuilder-browser/node_modules node tests/3.6.0/customizer.cjs /path/to/corbuilder /tmp/corbuilder-360-fixtures
```

`CHROMIUM_EXECUTABLE_PATH` permet d’utiliser un Chromium installé. Aucun serveur local n’est nécessaire : les ressources sont servies par interception dans le test. Le premier script vérifie les couleurs calculées au repos/survol/focus, les boutons dynamiques, la texture et l’alignement réel des bandeaux sur ordinateur/mobile (29 contrôles). Le second vérifie les interactions dans un Customizer simulé : choix visuels, synchronisation des boutons, icônes bibliothèque/médiathèque, variante inversée et réglages de texture.

Un contrôle sur un vrai site WordPress avec ses plugins reste nécessaire avant mise en production.
