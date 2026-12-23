# CorBuilder 3.16.0-beta.3

Base : 3.16.0-beta.2, avec son correctif du routage de l’accueil et la gestion des ensembles. La bêta 2 a été rétablie sur main avant cette version.

## Dupliquer une page

1. Ouvrir **CorBuilder → Pages et ensembles**.
2. Rechercher la page puis cliquer sur **Dupliquer** dans sa ligne.
3. Modifier le titre proposé (« Nom (copie) »). Laisser l’adresse vide pour obtenir une URL unique automatiquement, ou saisir une adresse libre.
4. Cliquer sur **Dupliquer et composer**. Le Customizer ouvre les sections du nouveau brouillon.
5. Enregistrer ses modifications, puis publier la nouvelle page quand elle est prête.

Le raccourci **Dupliquer cette page** est également disponible dans **Personnaliser → Sections des pages → [page]**. Enregistrer avant de quitter le Customizer : la copie utilise les dernières données enregistrées. Ce raccourci fonctionne même si la page ne figure pas parmi les 25 premiers résultats de la gestion.

La copie reprend les sections résolues, le panneau latéral, le contenu WordPress et son extrait, l’ordre, les paramètres de commentaires et de protection par mot de passe, le gabarit, l’image mise en avant et les réglages SEO CorBuilder. Les fichiers médias restent partagés. La copie est une page indépendante à la racine, en brouillon ; elle n’est ni ajoutée à un menu ni définie comme accueil. Les liens contenus dans les sections restent identiques. Les réglages SEO copiés peuvent être adaptés pour la nouvelle page.

Les liens d’ensemble, routes personnalisées, anciennes URL, verrous et métadonnées d’extensions ne sont pas copiés. La fonctionnalité existante « Créer une page → Partir de » bénéficie aussi de cette copie plus complète.

## Installation et reconstruction

Installer le ZIP depuis **Apparence → Thèmes → Ajouter un thème**, puis confirmer le remplacement de CorBuilder. Fermer puis rouvrir le Customizer.

`python3 releases/3.16.0-beta.3/build.py` reconstruit le ZIP déterministe depuis la bêta 2 et le patch lisible de ce dossier. Le catalogue des versions stables reste inchangé : cette version est une bêta.

Voir `tests/3.16.0-beta.3/README.md` pour les vérifications et leurs limites.
