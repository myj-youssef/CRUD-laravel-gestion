<?php
declare(strict_types=1);

/**
 * Contrôleur Frontal : Export CSV (compatible Microsoft Excel avec BOM UTF-8).
 */

require_once __DIR__ . '/app/bootstrap.php';

use App\Config\Database;
use App\Repositories\PersonneRepository;

$repository    = new PersonneRepository(Database::getConnection());
$search        = trim((string) ($_GET['q'] ?? ''));
$mentionFilter = trim((string) ($_GET['mention'] ?? ''));

$personnes = $repository->findAllFiltered($search, $mentionFilter);

$filename = 'export_personnes_' . date('Y-m-d_His') . '.csv';

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$output = fopen('php://output', 'wb');
if ($output !== false) {
    // BOM UTF-8 pour ouverture directe avec accents dans Excel
    fwrite($output, "\xEF\xBB\xBF");

    fputcsv($output, [
        'ID',
        'CIN',
        'Nom',
        'Prénom',
        'Email',
        'Téléphone',
        'Date de Naissance',
        'Âge',
        'Moyenne Générale (/20)',
        'Mention',
        'Fichier CV',
        'Date Création',
    ], ';');

    foreach ($personnes as $p) {
        fputcsv($output, [
            $p->id ?? '',
            $p->cin,
            $p->nom,
            $p->prenom,
            $p->email,
            $p->telephone,
            $p->dateNaissance,
            $p->age() ?? '',
            number_format($p->moyenneGenerale, 2, ',', ''),
            $p->mention,
            $p->cv ?? 'Non fourni',
            $p->dateCreation ?? '',
        ], ';');
    }

    fclose($output);
}
exit;
