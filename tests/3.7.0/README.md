# Régressions 3.7.0

Extraire `corbuilder-3.7.0.zip`, puis depuis la racine du dépôt :

```sh
mkdir -p /tmp/corbuilder-370-fixtures
php tests/3.7.0/regression.php /path/to/corbuilder /tmp/corbuilder-370-fixtures
NODE_PATH=/path/to/node_modules CHROMIUM_EXECUTABLE_PATH=/path/to/chromium node tests/3.6.0/browser.cjs /path/to/corbuilder /tmp/corbuilder-370-fixtures
NODE_PATH=/path/to/node_modules CHROMIUM_EXECUTABLE_PATH=/path/to/chromium node tests/3.7.0/browser.cjs /path/to/corbuilder /tmp/corbuilder-370-fixtures
NODE_PATH=/path/to/node_modules CHROMIUM_EXECUTABLE_PATH=/path/to/chromium node tests/3.7.0/customizer.cjs /path/to/corbuilder /tmp/corbuilder-370-fixtures
```

PHP CLI avec ctype et mbstring ; Node avec Playwright et jQuery. `CHROMIUM_EXECUTABLE_PATH` est facultatif si le Chromium de Playwright est installé.

Résultats : **178 contrôles PHP**, **29 contrôles navigateur existants**, **75 nouveaux contrôles navigateur**, et interactions dans un Customizer simulé. Le harnais 3.4.0 charge conditionnellement le module d’animation s’il existe, afin de rester utilisable sur les anciennes archives.

Couverture : combinaison des quatre variantes et huit choix de couleur, compatibilité de l’inversion et des icônes, rejet des valeurs inconnues, schémas des images et répéteurs, exclusion des fonds, rendus des cartes avec/sans image et avec voile indépendant, quatre SVG de disposition CTA. Le navigateur mesure les centres du titre sur ordinateur/mobile, les couleurs calculées dans les contextes clairs/sombres et selon le style global, les transformations suivant le scroll et la réduction des animations. Le Customizer vérifie la sauvegarde séparée des variantes/couleurs/inversion, le choix des dispositions CTA, le fond de carte et le masquage de l’animation quand l’image devient un fond.

Le site WordPress du client et ses plugins ne sont pas inclus dans cet environnement. Prévoir un contrôle sur le site après installation.
