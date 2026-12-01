# Polices indépendantes — 3.5.0

Sur le thème extrait du ZIP, lancer depuis la racine du dépôt :

```sh
mkdir -p /tmp/corbuilder-350-fixtures
php tests/3.5.0/typography.php /path/to/corbuilder /tmp/corbuilder-350-fixtures
```

Résultat attendu : **79 contrôles**. Le test utilise les véritables fonctions du thème avec un petit environnement WordPress simulé. Il vérifie les quatre contrôles du Customizer, les dix polices, les valeurs par défaut de chaque ancien style, les choix indépendants, les valeurs invalides, les fichiers de polices, les dépendances des feuilles de style et la distinction entre un choix explicite et une simple ouverture de l’aperçu.

Le test navigateur utilise Playwright et Chromium :

```sh
npm install --prefix /tmp/corbuilder-browser playwright
/tmp/corbuilder-browser/node_modules/.bin/playwright install chromium
NODE_PATH=/tmp/corbuilder-browser/node_modules node tests/3.5.0/browser.cjs /path/to/corbuilder /tmp/corbuilder-350-fixtures/typography-fixtures.json
```

`CHROMIUM_EXECUTABLE_PATH` permet d’utiliser un Chromium déjà installé. Les ressources du thème sont servies par interception des requêtes dans le test ; aucun serveur local n’est nécessaire. Résultat attendu : **33 contrôles navigateur**, dont les polices réelles des anciens styles, les niveaux indépendants, le H3 isolé, les titres fusionnés/animés, les exceptions locales et le chargement des polices incluses.

Ces vérifications ne remplacent pas un essai sur une installation WordPress avec ses plugins avant mise en production.
