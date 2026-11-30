<?php
declare(strict_types=1);

/**
 * Contrôleur Frontal : Suppression sécurisée d'une personne et nettoyage du CV PDF associé.
 */

require_once __DIR__ . '/app/bootstrap.php';

use App\Config\Database;
use App\Core\Csrf;
use App\Core\Flash;
use App\Repositories\PersonneRepository;
use App\Services\CvUploadService;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Flash::set('warning', 'La suppression requiert une requête POST sécurisée.');
    redirect('index.php');
}

if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
    Flash::set('danger', 'Erreur de sécurité : jeton CSRF invalide lors de la tentative de suppression.');
    redirect('index.php');
}

$identifier = trim((string) ($_POST['cin'] ?? $_POST['id'] ?? ''));
if ($identifier === '') {
    Flash::set('danger', 'Identifiant CIN manquant pour exécuter la suppression.');
    redirect('index.php');
}

$pdo           = Database::getConnection();
$repository    = new PersonneRepository($pdo);
$uploadService = new CvUploadService();

$personne = $repository->findByIdentifier($identifier);
if ($personne === null) {
    Flash::set('warning', "Aucun dossier trouvé correspondant à l'identifiant « {$identifier} ».");
    redirect('index.php');
}

if ($repository->deleteByCin($personne->cin)) {
    $uploadService->deleteFileIfNotSample($personne->cv);
    Flash::set(
        'success',
        sprintf("Le dossier de %s (CIN : %s) a été supprimé avec succès.", $personne->fullName(), $personne->cin)
    );
} else {
    Flash::set('danger', 'Impossible de supprimer cet enregistrement.');
}

redirect('index.php');
