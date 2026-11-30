<?php
declare(strict_types=1);

/**
 * Contrôleur Frontal : Liste paginée, recherche, filtrage par mention et tri.
 */

require_once __DIR__ . '/app/bootstrap.php';

use App\Config\Database;
use App\Core\Paginator;
use App\Repositories\PersonneRepository;

$pdo = Database::getConnection();
$repository = new PersonneRepository($pdo);

$search        = trim((string) ($_GET['q'] ?? ''));
$mentionFilter = trim((string) ($_GET['mention'] ?? ''));
$sortBy        = trim((string) ($_GET['sort'] ?? 'date_creation'));
$sortDir       = trim((string) ($_GET['dir'] ?? 'DESC'));
$currentPage   = max(1, (int) ($_GET['page'] ?? 1));
$perPage       = 10;

$totalItems = $repository->countFiltered($search, $mentionFilter);
$paginator  = new Paginator($totalItems, $perPage, $currentPage);

$personnes = $repository->findPaginated(
    search:        $search,
    mentionFilter: $mentionFilter,
    sortBy:        $sortBy,
    sortDir:       $sortDir,
    limit:         $paginator->perPage,
    offset:        $paginator->offset
);

$stats = $repository->getStatistics();
$pageTitle = 'Annuaire des Personnes';

require __DIR__ . '/views/layouts/header.php';
require __DIR__ . '/views/personnes/index.php';
require __DIR__ . '/views/layouts/footer.php';
