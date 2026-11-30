# Gestion académique et RH

Annuaire Laravel pour gérer des dossiers individuels, leurs résultats et leurs CV PDF. Le tableau de bord affiche la répartition par année de naissance et par mention avec [Laravel Daily Laravel Charts](https://github.com/LaravelDaily/laravel-charts). Les comptes opérateurs sont créés via Artisan.

## Installation locale sous WampServer

L’installation requiert PHP 8.3 ou supérieur, Composer 2, MySQL et les extensions PHP pdo_mysql, fileinfo, mbstring, openssl et XML. Le PHP d’Apache et celui du terminal peuvent différer. Vérifiez le terminal avec `php -v` et `php --ini`. Les tests utilisent aussi pdo_sqlite.

1. Clonez ce dépôt et sélectionnez la branche Laravel si le pull request est encore ouvert.
2. Dans phpMyAdmin, créez une base MySQL vide, par exemple `gestion_academique`.
3. Depuis le dossier du dépôt, exécutez les commandes suivantes.

```powershell
Copy-Item .env.example .env
composer install
php artisan key:generate
```

4. Renseignez les paramètres `DB_*` dans `.env` pour votre instance WampServer.
5. Appliquez les migrations et créez un compte. La commande demande le mot de passe dans le terminal.

```powershell
php artisan migrate
php artisan operateur:creer operateur@example.test --nom="Opérateur"
php artisan serve
```

6. Ouvrez [localhost:8000](http://localhost:8000). Pour lancer le portail via Apache, réglez le DocumentRoot de l’hôte virtuel WampServer sur `public/`, activez les règles de `public/.htaccess` et ajustez `APP_URL`. Le stockage des CV se trouve dans `storage/app/private/cv`. Pour permettre un fichier de 3 Mio, utilisez par exemple `upload_max_filesize=4M` et `post_max_size=8M` dans le PHP qui traite les requêtes.

## Démonstration et tests

```powershell
php artisan db:seed
composer test
```

Le seeder local ajoute cinq dossiers fictifs et peut être relancé sans doublon. L’effectif de référence est de cinq personnes, la moyenne de 14,48/20 et les cinq années de naissance sont distinctes. Modifiez la note ou la date de naissance d’un dossier pour observer les changements. Ajoutez un PDF de démonstration pour tester l’aperçu, le téléchargement et le remplacement. Chart.js 2.9.4 est fourni localement avec sa licence et fonctionne sans CDN.

Les suppressions de CV qui échouent sont mises en attente. Exécutez `php artisan cv:nettoyer` manuellement ou planifiez `php artisan schedule:run` toutes les minutes si l’application tourne en continu.

## Récupération des dossiers historiques

Préparez une copie de la table MySQL historique `personne` dans une base distincte sur le même serveur. Donnez au compte MySQL de l’application un accès en lecture sur cette copie. Si des dossiers référencent un CV, préparez également une copie locale du dossier historique `uploads`. La simulation contrôle les dossiers avant leur écriture.

```powershell
php artisan annuaire:importer tp_php_copie --cv="C:\chemin\vers\uploads"
php artisan annuaire:importer tp_php_copie --cv="C:\chemin\vers\uploads" --apply
```

L’import conserve les identifiants et les dates historiques disponibles, recalcule les mentions et attribue des chemins privés aux CV. Les conflits et les fichiers manquants sont signalés par identifiant. Corrigez la copie et relancez la simulation. Comparez les effectifs et les références CV avant de basculer vers la nouvelle base. Importez les données historiques dans une base sans dossier de démonstration.
