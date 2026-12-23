# CorBuilder 3.17.1 — correction du lien d’export HTML

La gestion des pages recevait une URL déjà encodée pour du HTML (`&amp;`). Le JavaScript affectait directement cette chaîne au lien : WordPress recevait alors `amp;post` et `amp;_wpnonce` au lieu de `post` et `_wpnonce`, et refusait le jeton avec le message « Le lien suivi est expiré ».

Le générateur renvoie maintenant une URL brute, utilisable dans une réponse JSON et dans le DOM. Les sorties HTML des actions WordPress et du Customizer continuent à utiliser `esc_url()`. Le contrôle du jeton et des permissions est conservé.

Installer **3.17.1** depuis **Apparence → Versions → Actualiser**, puis recharger **CorBuilder → Pages et ensembles** pour régénérer les liens d’export. Ne pas réutiliser un ancien onglet d’erreur.

`python3 releases/3.17.1/build.py` reconstruit le ZIP depuis la 3.17.0 inchangée et le patch de ce dossier. Le reste de l’export n’a pas changé. Voir les [tests](../../tests/3.17.1/README.md).
