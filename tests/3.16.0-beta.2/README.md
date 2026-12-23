# Vérifications de la 3.16.0-beta.2

## Exécuté pour ce correctif

- `routing.php` : 14 assertions ciblées avec dépendances WordPress simulées. L’accueil public et son aperçu conservent le routage natif ; les chemins racine ne déclenchent aucune requête de métadonnées ni redirection ; les URL d’ensemble, anciennes URL, pages indépendantes, aperçus et REST restent fonctionnels.
- Le même test échoue sur l’archive originale 3.16.0-beta.1 dès la première assertion : la racine est remplacée par une page d’ensemble.
- Syntaxe des 84 fichiers PHP et des scripts JavaScript concernés vérifiée ; comparaison de tous les fichiers de l’archive avec les sources testées.
- Construction reproductible depuis la 3.15.2 non modifiée ; seuls quatre fichiers diffèrent de la bêta 1 : `inc/page-series.php`, `inc/changelog.php`, `functions.php`, `style.css`.

Exécution ciblée :

```sh
python3 releases/3.16.0-beta.2/build.py
unzip corbuilder-3.16.0-beta.2.zip -d /tmp/corbuilder-beta2
php tests/3.16.0-beta.2/routing.php /tmp/corbuilder-beta2/corbuilder
```

L’environnement de cette session utilise PHP WebAssembly (`@php-wasm/cli`) pour le test et la syntaxe. Les dépendances simulées reproduisent le comportement de la requête de métadonnées quand sa valeur est vide. Ces tests ciblés ne remplacent pas une validation complète du Customizer sur une installation WordPress réelle.

## Scénarios d’intégration conservés

`integration.php`, `transfer.php` et `browser.cjs` sont repris de la bêta 1 et n’ont pas été réexécutés pour ce correctif. Ils nécessitent une installation WordPress jetable réelle avec le thème extrait et actif, un administrateur de test et des permaliens personnalisés. Ne pas les lancer sur un site à conserver : ils créent/modifient des contenus ; `transfer.php` remplace entièrement le contenu du site avec son propre export.

Aucune installation ou modification du site réel de Louis ou de son client n’a été effectuée.
