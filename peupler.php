<?php
declare(strict_types=1);

/**
 * Contrôleur Frontal : Peuplement de la base de données avec des enregistrements réalistes.
 */

require_once __DIR__ . '/app/bootstrap.php';

use App\Config\Database;
use App\Core\Csrf;
use App\Core\Flash;
use App\Repositories\PersonneRepository;
use App\Services\SeederService;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
        Flash::set('danger', 'Jeton CSRF invalide pour le peuplement de la base.');
        redirect('index.php');
    }
    $count = max(1, min(100, (int) ($_POST['nombre'] ?? 15)));
} else {
    // Supporte également un appel direct GET en environnement de TP (avec limite raisonnable)
    $count = max(1, min(50, (int) ($_GET['nombre'] ?? 15)));
}

$repository = new PersonneRepository(Database::getConnection());
$seeder     = new SeederService($repository);
$inserted   = $seeder->seed($count);

Flash::set('success', "{$inserted} nouveaux dossiers réalistes avec moyennes et mentions ont été générés avec succès !");
redirect('index.php');
