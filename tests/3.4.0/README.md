# Régressions 3.4.0

Les tests PHP utilisent les vraies fonctions et les vrais modules du thème avec des fonctions WordPress simulées. Ils couvrent les cinq changements, la migration des anciens boutons, les champs personnalisés, les icônes à l’import et les restrictions de l’éditeur de contenu.

Depuis la racine du dépôt, avec PHP 7.4 ou plus :

```sh
unzip -q corbuilder-3.4.0.zip -d /tmp/corbuilder-340
mkdir -p /tmp/corbuilder-fixtures
php tests/3.4.0/regression.php /tmp/corbuilder-340/corbuilder /tmp/corbuilder-fixtures
```

Résultat attendu : `PASS: 50 regression checks`.

Les tests navigateur utilisent Playwright et un Chromium installé. Ils vérifient le rendu des fonds et des images, les changements H3/paragraphe sans changement de style, le panneau mobile/clavier et l’édition des listes dans un Customizer simulé.

```sh
npm install --prefix /tmp/corbuilder-browser playwright jquery
/tmp/corbuilder-browser/node_modules/.bin/playwright install chromium
cp /tmp/corbuilder-fixtures/fixture.html /tmp/corbuilder-fixtures/index.html
cp /tmp/corbuilder-340/corbuilder/style.css /tmp/corbuilder-fixtures/
cp /tmp/corbuilder-340/corbuilder/assets/headings.js /tmp/corbuilder-340/corbuilder/assets/panel.js /tmp/corbuilder-340/corbuilder/assets/customizer.js /tmp/corbuilder-340/corbuilder/assets/customizer.css /tmp/corbuilder-fixtures/
cp /tmp/corbuilder-browser/node_modules/jquery/dist/jquery.min.js /tmp/corbuilder-fixtures/jquery.js
cp tests/3.4.0/customizer.fixture.html /tmp/corbuilder-fixtures/customizer.html
cp tests/3.4.0/placeholder.svg /tmp/corbuilder-fixtures/
python3 -m http.server 8765 --directory /tmp/corbuilder-fixtures
```

Dans un autre terminal :

```sh
NODE_PATH=/tmp/corbuilder-browser/node_modules node tests/3.4.0/browser.cjs
NODE_PATH=/tmp/corbuilder-browser/node_modules node tests/3.4.0/customizer.cjs
```

`CHROMIUM_EXECUTABLE_PATH` permet d’utiliser un autre exécutable Chromium. Un URL de base peut être passé en premier argument aux deux tests.

Un contrôle sur un vrai WordPress avec ses plugins reste nécessaire avant mise en production ; ces tests n’effectuent ni installation WordPress ni envoi d’e-mail.
