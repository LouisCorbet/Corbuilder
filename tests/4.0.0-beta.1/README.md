# Vérifications de CorBuilder Studio 4.0.0-beta.1

Extraire le ZIP dans un dossier de travail. PHP avec ctype, mbstring et DOM ; Node avec Playwright, jQuery 3, React 18 et ReactDOM 18 ; Chromium.

```sh
mkdir -p /tmp/corbuilder-v4-fixtures
php tests/4.0.0-beta.1/server.php /path/to/corbuilder /tmp/corbuilder-v4-fixtures
php tests/3.4.0/regression.php /path/to/corbuilder /tmp/corbuilder-v4-fixtures
php tests/3.5.0/typography.php /path/to/corbuilder /tmp/corbuilder-v4-fixtures
node tests/4.0.0-beta.1/studio.cjs /path/to/corbuilder /tmp/corbuilder-v4-fixtures
node tests/4.0.0-beta.1/classic.cjs /path/to/corbuilder /tmp/corbuilder-v4-fixtures
node tests/4.0.0-beta.1/classic-typography.cjs /path/to/corbuilder /tmp/corbuilder-v4-fixtures
python3 tests/4.0.0-beta.1/package.py
```

Définir `NODE_PATH` et `CHROMIUM_EXECUTABLE_PATH` selon l’installation locale. Vérifier également tous les PHP avec `php -l` et les trois scripts modifiés/ajoutés avec `node --check`.

- **35 contrôles serveur Studio** : permissions, type/statut des cibles, routes GET/POST, lecture sans cache, conservation de tous les types de section de page, format partagé avec le Customizer, isolation des autres réglages, révision périmée, requêtes invalides, champs imbriqués, erreur d’enregistrement, suppression de la dernière section, lien de brouillon et isolation des assets.
- **51 contrôles historiques** de migration/rendu et **79 contrôles de typographie**.
- **Navigateur Studio** : modification du titre, conservation en changeant de catégorie, sélection d’image, opacité conditionnelle, réglages d’images de cartes, duplication/déplacement/suppression, catalogue/recherche, sauvegarde et nouvelle tentative après erreur, Ctrl+S, garde de changement de page, absence de fuite d’état interne dans les données enregistrées. Montage de tous les types de section de page et de leurs quatre catégories. Affichage à 390 px, catalogue modal et fermeture par Échap.
- **Deux scénarios de l’ancien Customizer**, adaptés au chargement du module de champs partagé : tailles d’images, séparateur inversé, panneaux latéraux ; typographies locales, dispositions, boutons, couleurs, inversion, icônes et textures.
- **Archive** : racine `corbuilder/`, version cohérente, empreintes, anciennes archives inchangées et comparaison des fichiers avec la 3.15.2. Aucun fichier de rendu public fonctionnel n’est modifié.

Les tests utilisent une simulation de WordPress et de sa médiathèque. Ils ne constituent pas une installation sur un vrai site, ni un test des plugins, du stockage WordPress réel ou des en-têtes HTTP d’un hébergement. Le nonce est confié à l’authentification native REST de WordPress ; la simulation ne reproduit pas tout ce mécanisme. La vérification de révision est optimiste, sans verrou de base de données entre Studio et le Customizer.

La suite historique `tests/3.9.0/regression.php` s’arrête sur `dark base card color without overlay`, **également sur l’archive 3.15.2 intacte**. C’est une incompatibilité préexistante de ce test avec les dernières options d’opacité des cartes, pas une régression introduite par Studio. Aucun changement de rendu des cartes n’a été inclus pour contourner ce test.
