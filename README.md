# Portail Académique & RH

Application de gestion des personnes reconstruite avec Laravel 13, Eloquent, Blade et le package Laravel Daily Charts. L’interface est en français. Aucune donnée ni aucun fichier de l’ancienne application PHP n’est importé.

Le rapport du projet initial, ses constats et les décisions de reconstruction sont dans [`docs/project-assessment.md`](docs/project-assessment.md).

## Fonctionnalités

- Création, consultation, modification et suppression des dossiers.
- Recherche, filtre par mention, tri et pagination.
- Calcul de la mention à partir de la moyenne.
- Upload optionnel de CV PDF (3 Mo maximum), stockage privé, aperçu et téléchargement réservés aux utilisateurs connectés.
- Export CSV filtré, compatible avec Excel et encodé en UTF-8.
- Indicateurs et graphiques des années de naissance et des mentions via `laraveldaily/laravel-charts`.
- Création explicite de données de démonstration via un formulaire POST authentifié.
- Inscription, connexion, limitation des tentatives de connexion et déconnexion.

## Prérequis

- PHP 8.3 ou supérieur, avec PDO et les extensions Laravel requises.
- Composer 2.
- MySQL ou SQLite.
- Node.js n’est pas requis pour le CSS livré; les vues chargent `public/css/app.css`.

## Installation locale

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Configurez ensuite `.env` avec les accès MySQL ou choisissez SQLite (`DB_CONNECTION=sqlite`) et créez `database/database.sqlite`. Lancez les migrations et le serveur :

```bash
php artisan migrate
php artisan serve
```

Ouvrez `http://127.0.0.1:8000`, créez un compte, puis connectez-vous. Les CV sont stockés sous `storage/app/private/cvs` et ne sont pas publiés par `storage:link`.

## Graphiques

Le projet utilise `laraveldaily/laravel-charts` (`^0.2.3`) avec Chart.js 2.5.0, appelé par le rendu du package. Cette version publiée du package est ancienne; vérifier sa compatibilité avant de faire évoluer Laravel ou Chart.js.

## Tests

Les tests utilisent une base SQLite en mémoire :

```bash
php artisan test
```

Ils couvrent l’authentification, les opérations CRUD, la validation des mentions, les filtres, l’export CSV et la protection/gestion des CV privés.

## Compte et accès

Les visiteurs peuvent créer un compte. Les pages de gestion, les exports, les statistiques, les actions de peuplement et les routes de CV exigent une session authentifiée. En production, configurez le serveur web pour ne servir que le dossier `public/`, utilisez HTTPS, configurez une base de données dédiée et désactivez les inscriptions ouvertes si le portail ne doit pas être accessible à tous les nouveaux comptes.
