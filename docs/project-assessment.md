# Rapport d’analyse du projet PHP CRUD

## État initial

Le dépôt contenait une application PHP 8 sans framework, avec des scripts PHP à la racine servant de contrôleurs, des vues PHP séparées, une couche PDO/MySQL et des classes MVC maison. L’interface et les données de démonstration étaient en français. Composer gérait l’autoloading PSR-4 et Faker; aucun test automatisé n’était présent.

Le modèle métier `Personne` comprenait CIN, nom, prénom, e-mail, téléphone, date de naissance, moyenne, mention calculée, CV PDF facultatif et dates de création/modification. Les fonctions présentes étaient :

- CRUD, fiche individuelle et formulaire partagé de création/modification.
- Recherche, filtre par mention, tri, pagination et statistiques KPI.
- Téléversement, remplacement, aperçu et téléchargement de CV PDF.
- Export CSV, graphiques et génération de dossiers de démonstration.

## Forces et risques constatés

Le projet avait déjà une validation serveur, des requêtes PDO préparées, une allowlist de champs de tri, un échappement HTML centralisé, des vérifications CSRF sur les principaux formulaires, et une validation des uploads PDF par extension, taille et MIME.

Les principales limites étaient structurelles et opérationnelles :

1. Le schéma utilisait une clé CIN et une clé numérique secondaire ainsi qu’une vue de compatibilité `utilisateurs`, tandis que des migrations de schéma ad hoc étaient déclenchées au démarrage.
2. Les erreurs de migration étaient journalisées puis ignorées, et le script SQL autonome supprimait/recréait la table.
3. Les CV se trouvaient dans un répertoire web-servi et les liens directs ne nécessitaient aucune authentification.
4. Les uploads et écritures SQL n’étaient pas coordonnés de façon atomique; un échec pouvait laisser des fichiers orphelins ou enlever un ancien CV avant la validation de la mise à jour.
5. Le peuplement de démonstration acceptait GET, bien qu’il modifie les données.
6. La bibliothèque JpGraph n’était pas fournie; le graphique reposait sur un fallback SVG maison.
7. Deux feuilles CSS coexistaient, sans suite de tests pour protéger les comportements.

## Reconstruction Laravel livrée

Le projet a été remplacé par Laravel 13 et utilise désormais Eloquent, migrations, Form Request, routes web, vues Blade, authentification session, validation Laravel, stockage privé local et Laravel Daily Charts (`laraveldaily/laravel-charts` `^0.2.3`).

La nouvelle application conserve les fonctionnalités et le français, mais démarre avec un schéma vierge sans reprise des dossiers ni des anciens CV. L’inscription crée des comptes; les pages de gestion, exports, statistiques, données de démonstration et routes de CV sont protégés par authentification. Les graphiques utilisent le package Laravel Daily pour les années de naissance et les mentions.

Les corrections importantes incluent le stockage des PDF hors du dossier public, le contrôle d’accès aux aperçus et téléchargements, les suppressions via POST/DELETE avec protection CSRF Laravel, la validation stricte des champs et une mise à jour de CV qui ne retire le précédent fichier qu’après la réussite de la transaction.

## Décisions et limites

- Aucun import des anciennes données ou fichiers n’est prévu.
- Les inscriptions sont ouvertes par défaut; en production, désactiver l’inscription publique si tous les comptes ne doivent pas accéder aux dossiers.
- La version publiée de Laravel Daily Charts (0.2.3) est ancienne et utilise Chart.js 2.5.0. Son intégration a été exercée sur Laravel 13, mais une mise à niveau du package/framework doit inclure une vérification de compatibilité.
- Les tests utilisent SQLite en mémoire; le fonctionnement MySQL reste à vérifier avec une instance configurée par l’environnement de déploiement.
