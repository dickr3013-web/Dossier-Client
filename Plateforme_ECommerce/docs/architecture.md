# Architecture technique

## Vue d’ensemble

```text
                         +-----------------------+
                         | Landing Page :5178    |
                         | inscriptions publiques|
                         +-----------+-----------+
                                     |
+--------------+  +---------------+  |  +---------------+  +---------------+
| Superadmin   |  | ShopAdmin     |  |  | Sales Manager |  | Stock Manager |
| React :5173  |  | React :5174   |  |  | React :5176   |  | React :5177   |
+------+-------+  +-------+-------+  |  +-------+-------+  +-------+-------+
       |                  |          |          |                  |
       |          +-------+-------+  |  +-------+-------+          |
       |          | Client :5175 |  |  | Delivery :5179|          |
       |          +-------+-------+  |  +-------+-------+          |
       +------------------+----------+----------+------------------+
                                     |
                          JSON / Bearer Sanctum
                                     |
                          +----------v----------+
                          | Laravel 12 API :8000|
                          +----------+----------+
                                     |
                          +----------v----------+
                          | SQLite locale       |
                          | database.sqlite     |
                          +---------------------+
```

## Structure des dossiers

```text
Plateforme_ECommerce/
├── backend/                         API Laravel unique
│   ├── app/Http/Controllers/Api/    contrôleurs par rôle
│   ├── app/Http/Middleware/         rôle, permission, tenant, certification
│   ├── app/Models/                  modèles Eloquent
│   ├── app/Services/                logique transactionnelle
│   ├── app/Support/                 résolution domaine et URL d’interface
│   ├── database/migrations/         schéma
│   ├── database/seeders/            données locales de démonstration
│   ├── routes/api.php               contrat API
│   └── tests/                       tests Unit/Feature
├── superadmin/frontend/             React Superadmin
├── shopadmin/frontend/              React Admin boutique
├── client/frontend/                 React boutique publique
├── Sales Manager/frontend/          React vendeuse
├── Stock Manager/frontend/          React gestionnaire de stocks
├── Landing page/frontend/           React acquisition/inscription
├── delivery/frontend/               React livreur
├── */Photos/                        maquettes
├── database.sqlite                  base locale active, non versionnable
└── start_*.bat                      scripts locaux, partiellement obsolètes
```

## Technologies

### Backend

- PHP `^8.2`.
- Laravel `^12.0`.
- Laravel Sanctum `^4.0`.
- PHPUnit `^11.5`.
- Intervention Image, Guzzle et Spatie Laravel Permission présents dans Composer.
- SQLite en local; autres connexions Laravel configurables. SGBD production : **À vérifier**.

### Frontend

- React/React DOM `^19.2.0`.
- React Router DOM `^7.13.1`.
- Vite `^7.3.1`.
- Tailwind CSS 4 via plugin Vite.
- Axios pour HTTP.
- Lucide React pour les icônes.
- Recharts/D3/Framer Motion selon les interfaces.
- Vite PWA pour Superadmin, ShopAdmin et Delivery.

## Ports et URLs locales

| Service | Port | Exemple |
|---|---:|---|
| API Laravel | 8000 | `http://localhost:8000/api` |
| Superadmin | 5173 | `http://localhost:5173/login` |
| Admin boutique | 5174 | `http://admin.{shop}.helpz.localhost:5174/login` |
| Client boutique | 5175 | `http://{shop}.helpz.localhost:5175/` |
| Vendeuse | 5176 | `http://sales.{shop}.helpz.localhost:5176/login` |
| Stock | 5177 | `http://stock.{shop}.helpz.localhost:5177/login` |
| Landing | 5178 | `http://localhost:5178/` |
| Livreur | 5179 | `http://livreur-{driver}.helpz.localhost:5179/login` |

Les valeurs sont surchargées par variables d’environnement. Ne pas coder un domaine de production avant validation.

## Multi-tenancy

`IdentifyBoutiqueMiddleware` résout la boutique dans cet ordre fonctionnel :

- paramètre de route `subdomain`;
- en-tête `X-Shop-Subdomain`;
- hôte courant via `TenantDomain`;
- boutique du compte authentifié lorsque pertinent.

Le middleware refuse qu’un utilisateur non Superadmin accède à une autre boutique que son `boutique_id`.

Les frontends Admin, Sales et Stock extraient le sous-domaine de l’hôte et envoient `X-Shop-Subdomain`. Le frontend Client l’envoie aussi aux routes publiques.

## Authentification et autorisation

- Login public : `POST /api/login`.
- Réponse : jeton personnel Sanctum et payload utilisateur.
- Stockage frontend : `localStorage`; les clés diffèrent selon certaines interfaces (`token`, `sm_token`, `delivery_token`).
- Header : `Authorization: Bearer <token>`.
- Cookies cross-origin non utilisés; `withCredentials: false`.
- 2FA : challenge TOTP pour les comptes activés.
- Vérification email : obligatoire pour `admin_boutique` et `sous_admin`.
- Livreur : rôle `livreur`, compte actif et middleware `certified` requis.
- URL livreur : l’en-tête `X-Driver-Portal-Id` empêche un livreur d’utiliser l’URL individuelle d’un autre.
- Permissions sous-admin : tableau JSON avec alias gérés par `User::hasPermission()`.

## Familles de routes API

### Publiques

- `/api/login`, `/login/two-factor`, `/forgot-password`, `/reset-password`.
- `/api/delivery/register` et suivi/resoumission livreur.
- `/api/shop-applications` et suivi/resoumission Boutique/Restaurant.
- `/api/landing/notify`.
- `/api/public/{subdomain}/*`, `/api/shop/*`, `/api/suivi/{token}`.
- `/api/webhooks/paiement`.

### Authentifiées

- Profil : `/api/me`, `/profile/*`, `/logout`.
- Superadmin : `/api/admin/*` et alias `/api/superadmin/*`.
- ShopAdmin : `/api/admin-boutique/*` et alias `/api/shopadmin/*`.
- Vendeuse : `/api/vendeuse/*`.
- Stock : `/api/gestionnaire-stocks/*`.
- Comptable boutique : `/api/comptable/*`.
- Livreur : `/api/livreur/*`.
- Comptable plateforme : `/api/comptable-plateforme/*`.

Le fichier `backend/routes/api.php` est la source de vérité complète.

## Modèle de données par domaine

### Identité et tenancy

- `users`, `shops`, `personal_access_tokens`, `sessions`, `password_reset_tokens`.
- `users.boutique_id`, `role`, `permissions`, vérification email, 2FA, certification, disponibilité et statut.

### Catalogue et ventes

- `products`, `variants`, `customers`, `orders`, `order_items`.
- Le prix réellement vendu est conservé dans `order_items.prix_unitaire`.

### Stock et livraison

- `stock_movements`, `driver_stock`, `driver_fees`, `driver_shop`.
- `driver_fees` contient région, ville, arrondissement, quartier, micro-zone, distance, tarif et activation.
- Les commandes contiennent quartier/micro-zone, événements de livraison et informations d’échec.

### Finance

- `commissions`, `wallets`, `wallet_transactions`, `withdrawal_requests`, `payments`.
- `shop_expenses`, `platform_expenses`, `platform_ledger`, `payment_accounts`.

### Onboarding

- `shop_requests`, `shop_request_documents`.
- `driver_documents`, champs candidature sur `users`.
- `landing_notifications`, `notifications`.

### Abonnements et analytique

- `subscription_categories`, `subscription_payments`, champs abonnement sur `shops`.
- `driver_subscriptions`, `driver_recommendations`.
- `sales_forecasts`, `sales_predictions`, `sales_features`, `daily_sales_aggregates`, `boutique_performance`.
- Plusieurs tables analytiques sont présentes mais vides dans la base locale; job de calcul réel : **À vérifier**.

## Flux de données sensibles

- Les documents sont stockés sur le disque Laravel `public` et référencés par chemin `/storage/...`.
- Les mots de passe sont hashés.
- Les demandes publiques utilisent des tokens aléatoires de suivi.
- Les sessions, tokens Sanctum, documents et bases locales ne doivent jamais être versionnés.
- Les emails utilisent le mailer Laravel. Si `MAIL_MAILER=log`, ils sont seulement écrits dans les logs locaux.

## PWA et branding

- ShopAdmin désactive le manifeste statique Vite et récupère `/api/manifest` depuis Laravel selon la boutique.
- Les contextes de boutique appliquent logo, nom, fond et couleur d’accent reçus de l’API.
- Superadmin et Delivery ont un manifeste Helpz statique.
- Le frontend Client isolé n’emploie pas `vite-plugin-pwa` dans son manifest npm : comportement PWA du site client **À vérifier**.

## Tests existants

La suite couvre notamment :

- résolution des sous-domaines;
- isolation rôles/boutiques;
- catalogue public;
- stock, wallet et commission idempotents;
- consultation des stocks par vendeuse et commande sur stock livreur;
- inscription et certification livreur;
- demandes Boutique/Restaurant;
- vérification email du personnel;
- 2FA TOTP;
- contrat Superadmin complet;
- interface Delivery et tarifs structurés.

## Démarrage local recommandé

Le fonctionnement exact de l’environnement dépend des `.env` locaux non versionnés.

```powershell
# Terminal 1
cd backend
php artisan serve --host=127.0.0.1 --port=8000

# Terminaux suivants, dans chaque frontend requis
npm run dev
```

À la date de l’audit, `npm` global est cassé sur cette machine. Réparer le runtime npm ou utiliser un environnement Node sain avant de conclure à une panne du projet. Les scripts `start_*.bat` ne couvrent pas tous les services et certains messages/ports sont anciens.
