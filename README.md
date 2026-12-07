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

- PHP 8.4 ou supérieur pour installer les versions verrouillées, avec PDO et les extensions Laravel requises.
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

## TP Laravel AI SDK

L’onglet **Assistant IA** est accessible après connexion. Il donne accès à la recherche textuelle,
à la lecture du recto et/ou du verso d’une CIN marocaine et aux commandes écrites ou vocales.
Le bouton **Vérifier avec l’IA** du formulaire fournit des avertissements avant l’enregistrement.
Les examens planifiés apparaissent sous **Dossiers à vérifier**.

```bash
composer install
php artisan migrate
```

Renseignez `OPENAI_API_KEY` dans votre fichier `.env` local. OpenAI est le fournisseur par défaut,
avec `gpt-4.1-mini` pour le texte et les images et `gpt-4o-mini-transcribe` pour la voix.
Pour utiliser un autre fournisseur, renseignez la clé que le SDK attend et configurez
`PERSONNES_AI_PROVIDER`. Le modèle doit accepter les images et les sorties structurées,
et le fournisseur doit prendre en charge la transcription. Les modèles peuvent être spécifiés dans
`PERSONNES_AI_MODEL` et `PERSONNES_AI_TRANSCRIPTION_MODEL`. Après une modification de `.env`,
lancez `php artisan config:clear` puis redémarrez le worker s’il est actif. Pour les imports,
réglez PHP sur `upload_max_filesize=10M` et `post_max_size=12M` ou plus.

### Démonstration du TP

| Point | Démonstration |
| --- | --- |
| 0. Recherche | Essayez « Les personnes nées en 1995 avec la mention Bien ». Le SDK extrait les filtres, puis Eloquent interroge l’annuaire. |
| 1. OCR | Importez une carte fictive. Vérifiez le CIN, le nom, le prénom et la naissance préremplis, puis complétez les autres champs avant l’enregistrement. |
| 2. Doublons | Créez deux fiches fictives proches avec des CIN et des e-mails distincts. Activez l’audit et lancez `php artisan personnes:auditer`. Consultez **Dossiers à vérifier** après passage du worker. |
| 3. Anniversaire | Donnez à une fiche de test le même jour et mois de naissance qu’aujourd’hui. Activez les anniversaires, gardez `MAIL_MAILER=log` et lancez `php artisan personnes:anniversaires`. Consultez `storage/logs/laravel.log` après passage du worker. |
| 4. Commandes | Dictez ou écrivez « Modifie le dossier EE123456. Son nouveau téléphone est le 0612345678 ». Remplacez le CIN par celui d’une fiche de test. Relisez le formulaire et enregistrez. Pour un ajout, indiquez « Ajoute » et les informations disponibles. |
| 5. Cohérence | Préparez un dossier avec un nom comme « Test Test », un domaine comme `gmial.com` ou une date aberrante, puis cliquez sur **Vérifier avec l’IA**. Les règles Laravel s’appliquent à chaque sauvegarde. |

Les propositions sont modifiables. L’audit compare chaque dossier avec une liste limitée de
candidats sélectionnés par des critères tels que les noms, les e-mails et les dates de naissance.
Il signale les similitudes et les corrections possibles sans modifier les fiches.
Le format CIN contrôlé est celui du projet. Ce contrôle vérifie une forme, sans certifier l’identité.

### Tâches planifiées

Dans `.env`, activez les traitements choisis avec `PERSONNES_AI_AUDIT_ENABLED=true` et/ou
`PERSONNES_AI_BIRTHDAYS_ENABLED=true`. L’audit traite un dossier par passage, chaque minute.
Les anniversaires sont programmés à 08 h, heure du Maroc, avec correspondance du jour et du mois.
`PERSONNES_AI_BIRTHDAY_LANGUAGE` accepte par exemple `français`, `arabe` ou `darija`.
Pour les tests locaux, lancez les deux processus dans des terminaux distincts.

```bash
php artisan queue:work
php artisan schedule:work
```

Sur un serveur, utilisez le worker permanent et lancez `php artisan schedule:run` toutes les
minutes via cron. Le journal des anniversaires évite un second envoi à la même fiche le même jour.
Si un envoi est marqué tenté avec `sent_at` vide, vérifiez le journal du transport avant toute
relance manuelle. Gardez le transport `log` pour la démonstration et configurez SMTP uniquement
pour les destinataires prévus. Utilisez des données fictives pendant le TP. Les images et les
enregistrements sont transmis au fournisseur configuré et l’application ne les conserve pas.
Le microphone du navigateur est disponible sur localhost ou HTTPS lorsque le navigateur le permet.

Tests automatisés avec réponses IA simulées : `php artisan test`.
