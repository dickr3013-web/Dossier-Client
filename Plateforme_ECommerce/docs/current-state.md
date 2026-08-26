# État courant vérifié

Date de l’audit : 26 août 2026.

## État Git avant le commit de handoff

- Racine Git : `C:\xampp\htdocs\Dossier Client`.
- Dossier projet : `C:\xampp\htdocs\Dossier Client\Plateforme_ECommerce`.
- Branche : `master`.
- HEAD avant handoff : `707d611`.
- Remote : `origin` → `https://github.com/dickr3013-web/Dossier-Client.git`.
- Divergence : branche locale en avance de 1 commit, en retard de 0.
- Fichiers Helpz suivis : 0.
- Fichiers Helpz présents dans `origin/master` : 0.
- Statut du projet Helpz : entièrement non suivi (`?? ./`).
- Changements indépendants : nombreux fichiers modifiés/non suivis dans `../webuy` et `../webuy-react`.

Le commit local `707d611` est extérieur à Helpz et contient notamment des fichiers de session historiques. Il ne doit pas être publié sans audit de secrets et décision explicite.

## Applications actives détectées

| Module | État code | Port Vite | Routes principales |
|---|---|---:|---|
| Backend Laravel | Actif | 8000 | `/api/*` |
| Superadmin | Actif | 5173 | `/superadmin/*` |
| ShopAdmin | Actif | 5174 | `/admin-boutique/*` |
| Client | Actif | 5175 | `/`, `/product/:id`, `/cart`, `/contact`, `/suivi/:token` |
| Sales Manager | Actif | 5176 | `/dashboard`, `/orders`, `/customers`, `/reports`, `/stocks`, `/account` |
| Stock Manager | Actif | 5177 | `/dashboard`, `/products`, `/movements`, `/driver-stock`, `/reports`, `/account` |
| Landing Page | Actif | 5178 | `/`, `/activites`, `/formulaire/*`, `/auth`, pages légales |
| Delivery | Actif | 5179 | `/dashboard`, `/livraisons`, `/historique`, `/statistiques`, etc. |

Le plugin Vite de Superadmin peut aussi servir ShopAdmin et Client sur le port 5173 selon l’hôte. Les patrons d’URL applicatifs canoniques pointent toutefois vers 5174 et 5175 en mode isolé.

## Modules limités aux maquettes

| Dossier | Contenu vérifié |
|---|---|
| `Restaurateur/Photos` | 90 images, aucun code |
| `Caissier/Photos` | 65 images, aucun code |
| `Fournisseur/Photos` | 65 images, aucun code |
| `Serveur/Photos` | 49 images, aucun code |
| `Cuisinier/Photos` | 33 images, aucun code |
| `Shop Accountant Manager/Photos` | 20 images, aucun code |
| `Superadmin Accountant Manager/Photos` | 16 images, aucun code |
| `Admin Livraison/Photos` | dossier vide |
| `designs/` | 17 images, aucun code |

## Maquettes des interfaces actives

- `superadmin/Photos` : 62 images; référence actuelle.
- `superadmin/Photos.1` : 43 images; ancienne référence à ne pas substituer automatiquement.
- `shopadmin/Photos` : 54 images.
- `client/Photos` : 29 images.
- `Sales Manager/Photos` : 18 images.
- `Stock Manager/Photos` : 18 images.
- `Landing page/Photos` : 26 images.
- `delivery/Photos` : 33 images.

## Backend et base locale

- Framework détecté : Laravel 12.54.1, PHP 8.2.12.
- Base configurée localement : `Plateforme_ECommerce/database.sqlite`.
- Sauvegarde présente : `database.before-unified-backend.sqlite`.
- Les 26 migrations listées par Laravel sont au statut `Ran`.
- La base locale contient notamment 4 boutiques, 10 utilisateurs, 16 produits, 28 variantes et 3 commandes au moment de l’audit. Ces nombres décrivent uniquement la copie locale et ne constituent pas des fixtures garanties.
- La base contient aussi des sessions et des jetons d’accès; elle ne doit pas être commitée ou transmise telle quelle.

Tables métier principales présentes : `shops`, `users`, `products`, `variants`, `customers`, `orders`, `order_items`, `stock_movements`, `driver_stock`, `driver_fees`, `driver_shop`, `shop_expenses`, `platform_expenses`, `commissions`, `wallets`, `wallet_transactions`, `withdrawal_requests`, `payments`, `activity_logs`, `shop_requests`, `shop_request_documents`, `driver_documents`, `landing_notifications`, `notifications`, `driver_subscriptions`, `driver_recommendations`, `subscription_categories` et `subscription_payments`.

## Dépendances et environnement

- Node détecté : 24.18.0.
- La commande `npm --version` échoue localement : le chemin global pointe vers un `npm-cli.js` absent.
- Les dossiers `node_modules` sont présents localement pour les frontends inspectés, mais ne doivent pas être versionnés.
- Composer utilise `composer.lock`.
- Les frontends utilisent React 19.2, React Router 7.13, Axios 1.16, Tailwind 4.2/4.3 et Vite 7.3 selon leurs manifests.
- Gestion des locks frontend incohérente : voir `CODEX_HANDOFF.md`.

## Vérifications fonctionnelles

- `php artisan migrate:status` : succès, 26 migrations exécutées.
- Suite backend `php artisan test --compact --no-ansi` : succès, 35 tests et 217 assertions.
- Builds Vite Superadmin, ShopAdmin, Client, Sales Manager, Stock Manager, Landing Page et Delivery : succès en invoquant directement le binaire Vite installé et en écrivant les sorties hors du projet.
- Avertissements de build non bloquants : bundles de plus de 500 kB pour Superadmin, ShopAdmin, Stock Manager et Delivery; base Browserslist/caniuse-lite ancienne pour les builds PWA.
- Recette visuelle exacte contre les maquettes : non automatisée, **À vérifier**.

## Écarts et dettes confirmés par le code

- Données synthétiques dans les statistiques/notifications d’abonnement Superadmin.
- Paiement abonnement ShopAdmin considéré immédiatement réussi.
- Intégration opérateur Mobile Money réelle absente.
- Documentation historique et scripts de démarrage partiellement obsolètes.
- Copies historiques ShopAdmin/Client présentes dans Delivery mais non routées.
- Plusieurs `.env` frontend ne sont pas explicitement ignorés.
- Aucune CI/CD détectée.
- Le statut initial `en_attente` versus `en_cours` d’une commande doit être clarifié.

## État des données locales

Les données locales sont utiles pour tester les écrans. Ne pas les supprimer. Elles ne font néanmoins pas partie d’un transfert Git sûr. Toute migration de données vers un autre environnement doit utiliser un mécanisme chiffré et contrôlé, après suppression/rotation des sessions et jetons. Procédure actuelle : **À vérifier**.
