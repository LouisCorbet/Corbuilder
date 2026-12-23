# Vérifications de la 3.18.0

Exécutées :

- 56 assertions PHP sur l’inventaire paginé, les types publics, exclusions, limites, permissions REST, jetons et rendu autorisé. Vérification du filtre qui empêche les archives consultées par un administrateur d’inclure des articles privés ou protégés. Les sources privées, protégées, internes, recherches, flux et routes inconnues sont refusées.
- Intégration DOM du moteur réel et de l’orchestrateur : inventaire en plusieurs lots, accueil dédupliqué, pages imbriquées avec accents et installation en sous-dossier, pagination découverte, ressource partagée téléchargée une seule fois, styles/polices/scripts externalisés, échec optionnel signalé, échec obligatoire bloquant, annulation et relance. Test de traversée de chemin ZIP et de fragments SVG.
- Validation du ZIP généré avec un lecteur indépendant Python : CRC, noms Unicode, absence de doublons, liens locaux HTML/CSS résolus vers des fichiers présents, image unique, police et rapport inclus. Aucun jeton REST ou source n’entre dans les fichiers HTML.
- Régression de l’export unitaire : intégration DOM 3.17.0, 17 assertions de permissions, 7 assertions du correctif d’URL 3.17.1 et passage réel de cette URL PHP par JSON vers le gestionnaire JavaScript.
- Syntaxe PHP et JavaScript, reconstruction déterministe de l’archive installable et comparaison de tous les fichiers livrés avec les sources testées.

```sh
php tests/3.18.0/server.php "$THEME"
node tests/3.18.0/site.cjs "$THEME" /tmp/corbuilder-site-test.zip
python3 tests/3.18.0/zip.py /tmp/corbuilder-site-test.zip
php tests/3.17.1/url.php "$THEME" /tmp/corbuilder-export-url.json
node tests/3.17.1/actions.cjs "$THEME" /tmp/corbuilder-export-url.json
node tests/3.17.0/dom.cjs "$THEME"
```

PHP exécuté avec `@php-wasm/cli` 3.1.72, DOM avec `jsdom` 26 (`JSDOM_PATH` possible). Les tests simulent WordPress et le réseau. Ils ne constituent pas une validation visuelle sur une installation WordPress réelle ni un test de charge sur 1 000 pages. Le site en ligne n’a pas été modifié.
