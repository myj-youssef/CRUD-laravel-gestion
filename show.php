<?php
declare(strict_types=1);

/**
 * Contrôleur Frontal : Consultation détaillée d'un profil (`?cin=...` ou `?id=...`).
 */

require_once __DIR__ . '/app/bootstrap.php';

use App\Config\Database;
use App\Core\Flash;
use App\Repositories\PersonneRepository;

$identifier = trim((string) ($_GET['cin'] ?? $_GET['id'] ?? ''));
if ($identifier === '') {
    Flash::set('warning', 'Veuillez sélectionner un dossier à consulter.');
    redirect('index.php');
}

$repository = new PersonneRepository(Database::getConnection());
$personne   = $repository->findByIdentifier($identifier);

if ($personne === null) {
    Flash::set('danger', "Aucun dossier trouvé pour la référence « {$identifier} ».");
    redirect('index.php');
}

$pageTitle = 'Fiche — ' . $personne->fullName();

require __DIR__ . '/views/layouts/header.php';
require __DIR__ . '/views/personnes/show.php';
require __DIR__ . '/views/layouts/footer.php';
