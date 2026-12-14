# Régressions 3.8.0

Extraire l’archive 3.8.0, puis lancer depuis la racine du dépôt :

```sh
mkdir -p /tmp/corbuilder-380-fixtures
php tests/3.8.0/regression.php /path/to/corbuilder /tmp/corbuilder-380-fixtures
php tests/3.5.0/typography.php /path/to/corbuilder /tmp/corbuilder-380-fixtures
NODE_PATH=/path/to/node_modules CHROMIUM_EXECUTABLE_PATH=/path/to/chromium node tests/3.8.0/browser.cjs /path/to/corbuilder /tmp/corbuilder-380-fixtures
NODE_PATH=/path/to/node_modules CHROMIUM_EXECUTABLE_PATH=/path/to/chromium node tests/3.8.0/customizer.cjs /path/to/corbuilder /tmp/corbuilder-380-fixtures
NODE_PATH=/path/to/node_modules CHROMIUM_EXECUTABLE_PATH=/path/to/chromium node tests/3.7.0/browser.cjs /path/to/corbuilder /tmp/corbuilder-380-fixtures
NODE_PATH=/path/to/node_modules CHROMIUM_EXECUTABLE_PATH=/path/to/chromium node tests/3.6.0/browser.cjs /path/to/corbuilder /tmp/corbuilder-380-fixtures
```

PHP avec ctype et mbstring ; Node avec Playwright et jQuery. Chromium standard ou Chromium Headless Shell. Les ressources web des nouveaux tests sont interceptées et servies depuis le thème extrait.

Résultats : **374 contrôles PHP** (178 précédents + 196 sur les styles locaux), **79 contrôles PHP des polices globales**, **32 nouveaux contrôles navigateur**, **104 contrôles navigateur précédents**, interactions du Customizer simulé. Syntaxe des 78 fichiers PHP et du JavaScript modifié vérifiée.

Couverture : champs sur chaque titre/sous-titre de section et carte, schémas idempotents, police/taille/couleur indépendantes à l’enregistrement, valeurs inconnues et limites en pixels, titres regroupés, H3 isolés, anciens préréglages Image Head, sous-titre « Comme le titre », dix familles du catalogue. Rendu réel vérifié sur ordinateur/mobile dans les sections, CTA, Image Head, cartes, équipe et intertitres, avec chargement des polices locales même si la police globale est système. Le Customizer vérifie la sauvegarde séparée des réglages dans une section, une carte et Image Head et le masquage de la valeur en pixels hors mode personnalisé.

Le site WordPress du client et ses plugins ne sont pas inclus dans cet environnement ; un contrôle après installation reste nécessaire.
