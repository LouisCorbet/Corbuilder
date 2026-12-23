# Vérifications de la 3.17.0

Exécutées avec le thème extrait du ZIP :

- 17 assertions PHP sur les permissions, le jeton lié à la page, les brouillons/pages privées, le refus des pages internes/supprimées et des protections par mot de passe, et l’absence de publication lors de l’export.
- Intégration DOM de l’export : HTML analysé sans exécuter les scripts de la page, images/fonds/polices embarqués, imports CSS simples et conditionnels, imports circulaires, liens et ancres, images de visionneuse, cartes externes, formulaires neutralisés, scripts du thème embarqués et exécutables, scripts d’extensions exclus, ressources manquantes signalées, nouvelle préparation et refus d’un écran de connexion à la place de la page.
- Régression 3.16.0 : 33 assertions de duplication, 14 de routage et 26 d’interface passent. Le test d’interface historique émet deux avertissements de MutationObserver à la fermeture de ses DOM simulés ; ses assertions passent. Ces avertissements proviennent de son nettoyage et ne valident pas un défaut dans WordPress.
- Présence et destination du bouton d’export dans les actions de la gestion des pages.
- Syntaxe des cinq fichiers PHP et des deux fichiers JavaScript modifiés/vérification de la nouvelle entrée du Customizer.
- Reconstruction déterministe, intégrité ZIP et comparaison des fichiers livrés avec le thème testé.

Commandes, après extraction dans `$THEME` :

```sh
php tests/3.17.0/permissions.php "$THEME"
node tests/3.17.0/dom.cjs "$THEME"
node tests/3.17.0/actions.cjs "$THEME"
php tests/3.16.0/duplication.php "$THEME"
php tests/3.16.0/routing.php "$THEME"
node tests/3.16.0/interface.cjs "$THEME"
```

PHP a été exécuté avec `@php-wasm/cli` 3.1.72. Les tests DOM utilisent `jsdom` 26 (`JSDOM_PATH` possible). Ils utilisent un WordPress ou un réseau simulé, sans installation WordPress réelle. Ils ne prouvent pas la fidélité visuelle sur tous les modules ni l’interopérabilité avec toutes les extensions.

`export.cjs` fournit aussi un scénario Playwright optionnel (paquet et navigateur Chromium requis, `CHROMIUM_PATH` facultatif). Ce scénario n’a pas pu être exécuté ici : aucun binaire Chromium utilisable et téléchargement du navigateur indisponible. Aucun contrôle visuel sur un navigateur réel ni sur le site en ligne n’est revendiqué. Le site réel n’a pas été modifié.
