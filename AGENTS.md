# AGENTS.md

## Architecture DDD & Clean Architecture

- Respecter les domaines métier `Race`, `NutritionPlan`, `Food` et `User`. Garder leurs règles dans leur domaine ; réserver `Shared` aux concepts réellement transversaux.
- Orienter les dépendances vers le cœur : `UI -> Application -> Domain`. `Infrastructure` implémente les ports définis côté cœur ; la configuration Symfony câble les implémentations.
- `Domain` porte entités, objets-valeurs, invariants et contrats de repository. `Application` orchestre les cas d’usage, commandes, requêtes, handlers, ports et read models. `Infrastructure` contient persistance et adaptateurs. `UI` traduit HTTP et présente les résultats.
- Ne pas faire dépendre `Domain` ou `Application` de `UI` ou `Infrastructure`. N’ajouter aucune dépendance Symfony/ORM au `Domain`.
- Toute collaboration inter-domaines passe par un contrat explicite (port, repository public ou read model), avec orchestration dans `Application`. Pas d’accès à l’`Infrastructure` ou à l’`UI` d’un autre domaine, ni de mutation directe de ses entités ; ne pas étendre ces dépendances sans besoin concret.
- Préserver les frontières et l’arborescence existantes ; ne pas déplacer ni fusionner des domaines pour une commodité locale.

## Conventions de code

- Code et identifiants en anglais ; textes visibles dans l’interface en français.
- PHP 8.4+, Symfony 7.2, namespaces PSR-4 `App\`.
- Déclarer `strict_types=1`, typer propriétés, paramètres et retours. Préférer injection par constructeur, classes `final` et `readonly` quand l’état le permet.
- Suivre `.php-cs-fixer.dist.php` (`@Symfony`, `@PHP84Migration`).
- Garder les contrôleurs minces : HTTP et rendu uniquement. Twig présente les données ; appliquer les responsabilités de couches définies ci-dessus.
- Réutiliser les conventions et composants existants. Pas d’abstraction, dépendance ou état client sans besoin concret.

## Frontend

- Symfony + Twig reste le rendu principal. Tailwind CSS pour les styles ; HTML natif pour les formulaires. HTMX pour les mises à jour partielles utiles ; JavaScript minimal pour les interactions visuelles. Pas de framework JS sans besoin d’état client complexe.
- `npm ci` installe les dépendances ; `npm run watch` compile Tailwind en continu ; `npm run build` prépare les assets de production. Garder `package-lock.json` versionné ; `node_modules/` et `public/build/` restent générés.
- Garder filtres, recherche, tri et pagination côté serveur, dans l’URL `GET`. Ne pas recopier dans le navigateur les données ou règles métier du backend.
- Sémantique HTML, navigation clavier, libellés accessibles et mise en page mobile obligatoires. Respecter `prefers-reduced-motion`.
- Le code Figma est une référence visuelle, pas une source de données ni une implémentation à copier. Utiliser les données réelles de l’application et conserver son identité, sauf demande explicite de changement.

## Direction visuelle

- Police Manrope. Thème sombre « glass » : photo réelle en arrière-plan avec voile sombre ; cartes translucides `rgba(20, 23, 26, .36)`, flou 20px, bordure blanche subtile, rayon 28px, padding 18px. Texte blanc.
- Accent unique `#6B93FF`. Vert, ambre et rouge signalent uniquement des statuts. Bouton principal blanc, texte `#161616`, forme pilule, hauteur 42–44px.
- Rail de navigation compact à gauche sur grand écran ; navigation basse sur mobile. Cartes empilées sur petit écran.
- Pas de dégradé sur les cartes ou graphiques, ni de glow décoratif. Animations discrètes, décalage d’entrée d’environ 50ms entre cartes ; survol avec léger lift/tilt. Désactiver ou réduire les mouvements selon `prefers-reduced-motion`.
- Toute photo ajoutée doit être une vraie photo, avec source et attribution visibles. Ne pas remplacer par une illustration générée ou un faux fond CSS.
