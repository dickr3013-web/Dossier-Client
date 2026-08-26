# Instructions de travail — Helpz

## Portée et lecture obligatoire

Ces règles s’appliquent à tout le dossier `Plateforme_ECommerce/`. Avant toute intervention, lire dans cet ordre :

1. `docs/CODEX_HANDOFF.md`
2. `docs/current-state.md`
3. `docs/architecture.md`
4. `docs/decisions.md`
5. `docs/todo.md`

Le dépôt Git réel est actuellement le dossier parent `Dossier Client/`, pas ce dossier projet. Ne jamais supposer que les autres projets voisins appartiennent à Helpz.

## Règles absolues

- Préserver le fonctionnement existant et les données locales. Ne supprimer ni réinitialiser une base, un fichier, une migration ou un asset sans demande explicite.
- Il n’existe qu’un backend actif : `backend/`. Ne recréer aucun backend dans une interface.
- Toutes les interfaces doivent consommer l’API Laravel et la BDD partagées. Ne pas remplacer une donnée indisponible par une donnée simulée ou codée en dur.
- Ne jamais exposer ou committer de secret, mot de passe, jeton, clé, `.env`, base locale, document téléversé, journal ou session.
- Ne jamais utiliser `git add .` dans l’état actuel du projet. Indexer uniquement les chemins explicitement concernés.
- Ne pas toucher aux modifications ou projets voisins, notamment `../webuy`, sans demande explicite.
- Ne jamais faire de `git reset --hard`, de nettoyage destructif ou de push forcé.

## Architecture et règles métier à préserver

- Backend : Laravel 12, PHP 8.2+, API sous `/api`, authentification par jetons Laravel Sanctum.
- Frontends actifs : React 19 + Vite 7 pour Superadmin, ShopAdmin, Client, Sales Manager, Stock Manager, Landing Page et Delivery.
- Multi-boutique : isoler les produits, clients, commandes, stocks, dépenses et réglages par `boutique_id`.
- Résolution du tenant : sous-domaine et/ou en-tête `X-Shop-Subdomain`; ne jamais faire confiance à un identifiant boutique envoyé par le client quand le compte authentifié fournit déjà le tenant.
- Permissions : conserver les contrôles serveur par rôle, permission, certification et statut du compte. Un simple masquage frontend n’est pas une autorisation.
- Authentification frontend : jeton Bearer Sanctum, pas de cookie credentialed. Les appels Axios actuels utilisent `withCredentials: false`.
- Les administrateurs boutique et sous-admins doivent avoir un email vérifié avant l’accès. Les livreurs doivent être certifiés pour accéder à l’API Delivery.
- Une vendeuse consulte les stocks sans pouvoir les modifier. Lors d’une commande, elle saisit le prix unitaire négocié, puis choisit quartier, micro-zone et un livreur disponible; les options sont triées par tarif.
- La création publique d’une boutique, d’un restaurant ou d’un livreur passe par la Landing Page puis par une validation manuelle du Superadmin.
- Les URLs restent stables par rôle : admin boutique, vendeuse, stock et livreur utilisent les patrons documentés dans `docs/architecture.md`.

## UI/UX

- Les dossiers `Photos` de chaque interface sont les références visuelles. Pour Superadmin, utiliser `superadmin/Photos`, pas `superadmin/Photos.1`, sauf instruction explicite.
- Reproduire les écrans desktop et mobile, y compris boutons, onglets, icônes, modales, états vides, erreurs, chargements et interactions visibles.
- Ne pas annoncer une conformité « 100 % » sans comparaison écran par écran aux maquettes aux dimensions correspondantes.
- Conserver la palette propre au flux Landing : bleu Boutique, orange Restaurant, violet Livreur.
- Le branding des interfaces d’une boutique doit provenir de la BDD : nom, logo, arrière-plan et couleur d’accent. Ne pas coder Flexi ou une autre boutique en dur.
- Les rôles de plateforme, dont le livreur indépendant, peuvent garder le branding Helpz lorsque la maquette le prévoit.
- Préserver l’accessibilité de base : labels, focus clavier, contraste, textes d’erreur, boutons désactivés et responsive à partir de 320 px.

## Conventions de code

- PHP : PSR-12/Laravel, validation dans les contrôleurs ou Form Requests, transactions pour les écritures multi-tables, Eloquent ou Query Builder, réponses JSON cohérentes.
- React : composants fonctionnels, hooks, React Router, appels API centralisés dans `src/services/`, aucun appel direct à la BDD.
- Réutiliser les composants UI existants avant d’en créer de nouveaux.
- Respecter les noms métier français déjà exposés par l’API (`boutique_id`, `statut`, `livreur_id`, etc.) au lieu de multiplier les alias.
- Toute nouvelle migration doit être additive et réversible. Ne jamais modifier une migration déjà exécutée pour corriger une base existante; ajouter une migration.
- Ajouter ou adapter un test backend pour toute règle métier sensible : isolation tenant, permission, stock, finance, certification, paiement ou statut.

## Vérification attendue

Avant de conclure une modification :

- Backend : `cd backend` puis `php artisan test`.
- Frontend modifié : exécuter son script `build`; exécuter `lint` lorsqu’il existe et distinguer les erreurs nouvelles des dettes existantes.
- Pour une modification visuelle : ouvrir l’interface aux tailles desktop/mobile et comparer avec la ou les maquettes concernées.
- Pour une modification multi-tenant : tester au moins deux boutiques ou écrire un test d’isolation.
- Contrôler `git status`, le diff ciblé et l’absence de secrets avant tout commit.

À la date du handoff, la commande globale `npm` de la machine est cassée alors que `node` fonctionne. Voir `docs/current-state.md` avant d’attribuer ce problème au code.

## Git et secrets

- Le projet Helpz n’était pas suivi par Git lors de l’audit du 26 août 2026. Le remote ne contient donc pas encore le code de l’application.
- Plusieurs `.env` frontend ne sont pas couverts par leurs `.gitignore`. Les exclure explicitement avant toute future indexation du code.
- Exclure également `database.sqlite`, `database.before-unified-backend.sqlite`, `.pnpm-store/`, `node_modules/`, `vendor/`, `dist/`, `backend/storage/`, les uploads, les logs et `q-dev-chat-*.html`.
- Les seeders peuvent contenir des comptes locaux de démonstration. Ne jamais recopier leurs identifiants dans la documentation ou un message.
- Si une action Git doit inclure le code complet, traiter d’abord les blocages P0 de `docs/todo.md` et obtenir l’accord du propriétaire sur le dépôt/branche cible.
