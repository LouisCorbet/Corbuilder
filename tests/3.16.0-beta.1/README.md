# Vérifications de la 3.16 bêta

Les nouveaux scénarios utilisent une **installation WordPress jetable réelle**, avec le thème extrait et actif, un administrateur de test et des permaliens personnalisés. Ne pas les lancer sur un site à conserver : ils créent/modifient des contenus ; `transfer.php` remplace entièrement le contenu du site avec son propre export.

## Résultats

- PHP 8.4.28 ; intégration exécutée sous WordPress 6.9 et 7.2 avec SQLite Database Integration.
- **48 assertions d’intégration** : droits, méthode HTTP, création de pages indépendantes, copie de sections, modèles privés, données et modèle de travail distincts du public, SEO, conditions, images variables, boutons imbriqués, filtrage, recherche/pagination, révisions et conflits, URL réservées, collisions entre lignes, réimport CSV idempotent et conservation des lignes absentes, import/export d’ensemble, détachement et aperçu protégé.
- **Test de charge avec 1 000 pages WordPress réelles**, générées par lots, chacune avec son URL. Vérification du total généré, de leur exclusion de « Sections des pages » et de la pagination jusqu’à la page 40. Le premier passage a duré environ 32 secondes sur l’environnement local de test ; ce n’est pas une estimation pour un hébergement de production.
- **15 assertions d’export/import complet** : modèles et lignes privés, liens entre pages/modèles/lignes, clé stable, variables d’images, références de médias, sections publiées, SEO et URL restaurés après remplacement complet du site.
- **18 assertions navigateur** avec Chromium Headless et Playwright : création d’un ensemble et d’une ligne, ouverture du Customizer, catalogue existant, champ variable, sauvegarde du modèle de travail, application, publication, HTML public, URL canonique, modification d’adresse, redirection HTTP 301, sitemap, absence de débordement mobile et création d’une page indépendante ouvrant son éditeur.
- **79 assertions de typographie existantes** passées.
- Syntaxe des **84 fichiers PHP** du ZIP et des trois scripts JavaScript concernés validée. Les fichiers de l’archive reconstruite sont comparés octet par octet aux sources testées. La 3.15.2 et le catalogue stable restent inchangés.

Le navigateur ignore uniquement l’événement Chromium exact « Transition was aborted because of invalid state. ViewTransition opt-in disabled », émis lors d’une navigation interrompant une transition native. Les autres erreurs JavaScript font échouer le scénario.

## Exécution

```sh
python3 releases/3.16.0-beta.1/build.py
unzip corbuilder-3.16.0-beta.1.zip -d /path/to/wordpress/wp-content/themes
# Activer CorBuilder sur l’installation jetable, installer l’administrateur de test,
# configurer l’adresse http://127.0.0.1:8098 et des permaliens personnalisés.
php tests/3.16.0-beta.1/integration.php /path/to/wordpress/wp-load.php
php tests/3.16.0-beta.1/integration.php /path/to/wordpress/wp-load.php --scale
php tests/3.16.0-beta.1/transfer.php /path/to/wordpress/wp-load.php
PHP_BIN=php WORDPRESS_ROOT=/path/to/wordpress \
CHROMIUM_EXECUTABLE_PATH=/path/to/chromium-headless-shell \
CB_TEST_PASSWORD=local-test-only \
node tests/3.16.0-beta.1/browser.cjs
```

Le scénario navigateur démarre lui-même son serveur PHP local. Playwright doit être disponible dans l’environnement de test, pas dans le thème installé. Le test suppose un compte administrateur nommé `admin` ; le mot de passe de cet environnement jetable se règle par `CB_TEST_PASSWORD`.

## Limites

Aucune installation ni publication n’a été effectuée sur le site réel de Louis ou de son client. Les plugins SEO, caches de pages externes, configurations multisites, règles particulières du serveur et routes d’extensions tierces ne sont pas inclus dans ces tests. La présence dans un sitemap ne garantit pas l’indexation par Google.

L’ancienne chaîne `tests/3.9.0/regression.php` s’arrête sur « dark base card color without overlay » après 86 contrôles passés. La même erreur est reproduite avec l’archive **3.15.2 non modifiée** : cette assertion historique ne correspond plus au comportement des cartes introduit depuis. Le nouveau développement ne modifie pas ce comportement ; la chaîne n’est pas présentée comme entièrement passée.
