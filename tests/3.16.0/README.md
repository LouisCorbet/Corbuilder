# Vérifications de la 3.16.0

Exécutées avant publication :

- 33 assertions PHP sur la duplication avec stockage WordPress simulé : brouillon, contenu et échappement, sections, panneau, image, gabarit et SEO, source inchangée, copie indépendante, unicité des URL, anciennes routes réservées, erreurs, permissions, source supprimée/interne, échec de création.
- 26 assertions DOM avec JSDOM : bouton Dupliquer, formulaire prérempli, raccourci vers une source hors pagination, champs modifiables, envoi POST, double clic, affichage des erreurs et reprise, ouverture de l’éditeur de la nouvelle page.
- 14 assertions de non-régression du routage, dont l’accueil public et son aperçu.
- Syntaxe des 84 fichiers PHP et du JavaScript modifié.
- Reconstruction déterministe du ZIP ; comparaison de chaque fichier livré avec les sources testées.

Commandes depuis la racine du dépôt, après extraction du thème dans `/tmp/corbuilder-3.16/corbuilder` :

```sh
python3 releases/3.16.0/build.py
php tests/3.16.0/duplication.php /tmp/corbuilder-3.16/corbuilder
node tests/3.16.0/interface.cjs /tmp/corbuilder-3.16/corbuilder
php tests/3.16.0/routing.php /tmp/corbuilder-3.16/corbuilder
```

Le test DOM nécessite `jsdom` installé dans la résolution Node, ou la variable `JSDOM_PATH` pointant sur ce paquet. PHP a été exécuté avec `@php-wasm/cli` 3.1.72 (commande `php-wasm-cli`). Aucun de ces outils n’est requis par le thème installé.

Ces vérifications utilisent des dépendances WordPress simulées et un DOM simulé. Elles ne constituent pas une validation complète sur une installation WordPress réelle. Les scénarios d’intégration de la création des ensembles sont conservés sans être réexécutés ici. Le site réel n’a pas été modifié.

La promotion en 3.16.0 ne modifie que les identifiants de version, le libellé de la gestion des pages et l’historique affiché. La logique métier est conservée.
