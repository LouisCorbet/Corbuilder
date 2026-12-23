# Régression 3.17.1

- Reproduction de l’échec avec le générateur 3.17.0 et un double de `wp_nonce_url()` reproduisant son échappement HTML.
- 7 assertions sur les paramètres de l’URL brute, sa sérialisation JSON et l’échappement des actions HTML.
- Intégration de l’URL réellement générée par PHP dans le gestionnaire JavaScript via une réponse JSON : la destination contient bien `post=42` et `_wpnonce`, sans préfixes `amp;`. Vérification parallèle de l’action HTML WordPress.
- 17 assertions de permissions 3.17.0 réexécutées, dont le refus d’un jeton invalide.
- Intégration DOM de l’export 3.17.0 réexécutée avec succès.
- Syntaxe PHP, archive reconstruite de manière déterministe et correspondance de tous les fichiers livrés avec les sources testées.

```sh
php tests/3.17.1/url.php "$THEME" /tmp/corbuilder-export-url.json
node tests/3.17.1/actions.cjs "$THEME" /tmp/corbuilder-export-url.json
node tests/3.17.0/dom.cjs "$THEME"
```

Exécution avec `@php-wasm/cli` 3.1.72 et `jsdom` 26 (`JSDOM_PATH` possible). Les tests simulent WordPress et le DOM ; ils ne sont pas un test sur le site réel. Les contrôles de sécurité n’ont pas été retirés. Le site en ligne n’a pas été modifié.
