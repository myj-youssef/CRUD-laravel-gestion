# Portail Académique & RH — Projet Final CRUD PHP Avancé (Architecture MVC / OOP)

Ce projet est une refonte intégrale, professionnelle et orientée objet de l'application **CRUD PHP**, conçue pour répondre aux exigences d'un projet final de cours **PHP Avancé**.

---

## 1. Audit Technique du Projet Initial & Corrections Apportées

| Problème identifié dans l'archive initiale | Impact technique | Solution implémentée dans la refonte |
| :--- | :--- | :--- |
| **Incohérence critique de schéma BDD (`personne` vs `utilisateurs`)** | `database.sql` et `supprimer.php` utilisaient la table `personne` (`cin`, `cv`), tandis que `index.php`, `ajouter.php`, `modifier.php`, `show.php`, `peupler.php` et `graphe.php` interrogeaient une table inexistante `utilisateurs` (`id`, `fichier_cv`, `moyenne_generale`, `mention`), provoquant un crash SQL immédiat. | Schéma unifié dans `database.sql` (table `personne` complète incluant `id`, `cin`, `moyenne_generale`, `mention`, `cv` + vue SQL de compatibilité `utilisateurs`) et **auto-migration au démarrage** dans `App\Config\Database`. |
| **Fonctions de sécurité écrites mais jamais appelées** | `functions.php` contenait des fonctions de validation, de jeton CSRF et d'upload sécurisé qui n'étaient appelées dans aucune page (`ajouter.php` et `modifier.php` inséraient `$_POST` directement). | Architecture orientée objet stricte (`declare(strict_types=1)`) où chaque contrôleur passe systématiquement par `Csrf::verify()`, `PersonneValidator` et `CvUploadService`. |
| **Faille d'upload arbitraire (RCE) dans `ajouter.php`** | `move_uploaded_file($_FILES['cv']['tmp_name'], 'uploads/' . $cv_name)` sans vérification d'extension, de taille ni de type MIME réel. | Service `CvUploadService` vérifiant l'extension `.pdf`, la taille (max 3 Mo), la signature MIME réelle via `finfo` (`application/pdf`) et renommant le fichier de façon cryptographique (`cv_CIN_timestamp_token.pdf`). |
| **Suppression via simple lien `GET`** | `index.php` déclenchait la suppression via `<a href="supprimer.php?id=...">`, vulnérable au CSRF et cassé car `supprimer.php` cherchait `WHERE cin = ?`. | Formulaire `POST` sécurisé avec jeton CSRF, confirmation utilisateur, résolution hybride (`cin` ou `id`) et suppression automatique du fichier PDF associé. |
| **Dépendance externe manquante dans `graphe.php`** | `require_once 'jpgraph/src/jpgraph.php'` provoquait une erreur fatale `Failed opening required` car la bibliothèque n'était pas fournie. | Double moteur graphique dans `graphe.php` : utilise JpGraph s'il est installé, ou génère nativement un graphique vectoriel SVG haute définition côté serveur, intégré dans un tableau de bord analytique complet. |
| **Absence de gestion du CV en modification (`modifier.php`)** | Impossible de voir ou remplacer le CV lors de l'édition d'un dossier, et perte des saisies en cas d'erreur. | Formulaire unifié et persistant (« sticky form ») gérant l'aperçu du CV actuel, le remplacement sécurisé du PDF et l'affichage des erreurs champ par champ. |
| **Absence de recherche, tri, pagination et export** | `index.php` chargeait toute la table sans filtre ni pagination (problématique après `peupler.php`). | Barre de recherche multicritères, filtre par mention, tri dynamique, pagination orientée objet (`Paginator`) et export CSV compatible Excel (`export.php`). |

---

## 2. Nouvelle Architecture Orientée Objet (PSR-4)

```text
CRUD_PHP/
├── app/
│   ├── bootstrap.php                  # Initialisation session sécurisée, constantes & autoloader PSR-4
│   ├── Config/
│   │   └── Database.php               # Connexion PDO Singleton + création/migration automatique de la BDD
│   ├── Core/
│   │   ├── Csrf.php                   # Génération et vérification cryptographique des jetons CSRF
│   │   ├── Flash.php                  # Messages flash éphémères en session
│   │   ├── Helpers.php                # Fonctions d'échappement XSS `e()`, calcul des mentions, redirections
│   │   └── Paginator.php              # Logique de pagination complète
│   ├── Models/
│   │   └── Personne.php               # Entité métier fortement typée (PHP 8 readonly properties)
│   ├── Repositories/
│   │   └── PersonneRepository.php     # Couche d'accès aux données PDO (CRUD, recherche, filtres, statistiques)
│   └── Services/
│       ├── CvUploadService.php        # Validation MIME, stockage sécurisé et nettoyage des CV PDF
│       ├── PersonneValidator.php      # Validation serveur exhaustive (CIN, Nom/Prénom, Email, Tél, Âge, Moyenne)
│       └── SeederService.php          # Générateur de dossiers réalistes avec moyennes et mentions
├── views/
│   ├── layouts/
│   │   ├── header.php                 # En-tête responsive, barre de navigation et alertes flash
│   │   └── footer.php                 # Pied de page
│   └── personnes/
│       ├── index.php                  # Vue annuaire avec cartes KPI, filtres, tableau et pagination
│       ├── form.php                   # Vue formulaire partagée (Ajout / Modification)
│       ├── show.php                   # Fiche détaillée avec visionneuse PDF intégrée
│       └── graphe.php                 # Tableau de bord analytique et graphique des naissances
├── assets/
│   └── css/
│       └── styles.css                 # Feuille de style moderne et responsive
├── uploads/                           # Stockage sécurisé des CV PDF (.htaccess + index.php + fichiers exemples)
├── index.php                          # Contrôleur frontal : Annuaire, recherche, filtres et pagination
├── ajouter.php                        # Contrôleur frontal : Création d'un dossier
├── modifier.php                       # Contrôleur frontal : Modification d'un dossier
├── supprimer.php                      # Contrôleur frontal : Suppression sécurisée POST
├── show.php                           # Contrôleur frontal : Fiche détaillée & aperçu PDF
├── peupler.php                        # Contrôleur frontal : Génération de données de démonstration
├── graphe.php                         # Contrôleur frontal : Statistiques & génération du graphique serveur
├── export.php                         # Contrôleur frontal : Export CSV (UTF-8 BOM pour Excel)
├── config.php & functions.php         # Façades de rétrocompatibilité avec le sujet initial du TP
├── database.sql                       # Script SQL complet (table `personne`, vue `utilisateurs` et données)
└── composer.json                      # Configuration PSR-4 (`App\` -> `app/`)
```

---

## 3. Installation & Lancement Rapide

### Option A — Serveur intégré PHP (recommandé pour tester immédiatement)
1. Assurez-vous que votre serveur MySQL local (XAMPP, WAMP, Laragon ou MAMP) est démarré.
2. Importez `database.sql` dans phpMyAdmin (ou laissez l'application créer et initialiser automatiquement la base `tp_php` au premier lancement !).
3. Depuis le dossier du projet, lancez :
   ```bash
   php -S localhost:8000
   ```
4. Ouvrez `http://localhost:8000/index.php` dans votre navigateur.

### Option B — XAMPP / WampServer / Laragon
1. Placez le dossier `CRUD_PHP` dans `htdocs/` (XAMPP) ou `www/` (WAMP).
2. Ouvrez `http://localhost/CRUD_PHP/index.php`.

### Configuration Base de Données
Si votre serveur MySQL utilise un mot de passe ou un port personnalisé, modifiez les constantes dans `app/bootstrap.php` (ou définissez les variables d'environnement `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`).
