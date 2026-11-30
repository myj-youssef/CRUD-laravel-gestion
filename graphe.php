<?php
declare(strict_types=1);

/**
 * Contrôleur Frontal : Statistiques et Graphique des naissances.
 * - En mode `?format=image` : génère dynamiquement un graphique en barres (JpGraph si installé, sinon SVG vectoriel haute définition).
 * - En mode normal : affiche le tableau de bord statistique complet avec le graphique intégré.
 */

require_once __DIR__ . '/app/bootstrap.php';

use App\Config\Database;
use App\Repositories\PersonneRepository;

$repository = new PersonneRepository(Database::getConnection());
$stats      = $repository->getStatistics();

if (($_GET['format'] ?? '') === 'image') {
    $byYear  = $stats['by_year'] ?? [];
    $annees  = !empty($byYear) ? array_map('strval', array_keys($byYear)) : ['Aucune donnée'];
    $nombres = !empty($byYear) ? array_values($byYear) : [0];

    // 1. Si la bibliothèque JpGraph est présente dans le projet, on l'utilise
    $jpGraphPath = __DIR__ . '/jpgraph/src/jpgraph.php';
    $jpBarPath   = __DIR__ . '/jpgraph/src/jpgraph_bar.php';
    if (is_file($jpGraphPath) && is_file($jpBarPath)) {
        require_once $jpGraphPath;
        require_once $jpBarPath;

        $graph = new \Graph(820, 420);
        $graph->SetScale('textint');
        $graph->SetMargin(55, 30, 45, 55);
        $graph->title->Set('Répartition des personnes par année de naissance');
        $graph->xaxis->SetTickLabels($annees);
        $graph->xaxis->SetLabelAngle(45);
        $graph->yaxis->title->Set('Nombre de personnes');

        $barplot = new \BarPlot($nombres);
        $barplot->SetFillColor('#2563eb');
        $barplot->value->Show();
        $graph->Add($barplot);
        $graph->Stroke();
        exit;
    }

    // 2. Générateur SVG vectoriel natif (aucune dépendance externe requise, netteté infinie)
    header('Content-Type: image/svg+xml; charset=utf-8');
    header('Cache-Control: no-store, max-age=0');

    $width       = 860;
    $height      = 420;
    $padLeft     = 65;
    $padRight    = 35;
    $padTop      = 55;
    $padBottom   = 75;
    $plotWidth   = $width - $padLeft - $padRight;
    $plotHeight  = $height - $padTop - $padBottom;
    $countBars   = max(1, count($annees));
    $maxVal      = max(1, max($nombres));
    $slotWidth   = $plotWidth / $countBars;
    $barWidth    = min(54, max(16, $slotWidth * 0.62));

    echo '<?xml version="1.0" encoding="UTF-8"?>';
    ?>
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 <?= $width ?> <?= $height ?>" width="100%" height="100%">
        <defs>
            <linearGradient id="barGrad" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0%" stop-color="#2563eb"/>
                <stop offset="100%" stop-color="#0ea5e9"/>
            </linearGradient>
        </defs>
        <rect width="<?= $width ?>" height="<?= $height ?>" rx="14" fill="#ffffff"/>
        <text x="<?= $width / 2 ?>" y="32" text-anchor="middle" font-family="system-ui, sans-serif" font-size="16" font-weight="700" fill="#0f172a">
            Répartition des dossiers par année de naissance
        </text>

        <!-- Grille horizontale et axe Y -->
        <?php for ($i = 0; $i <= 5; $i++):
            $yVal = (int) round(($maxVal / 5) * $i);
            $yPos = $padTop + $plotHeight - ($plotHeight * ($i / 5));
        ?>
            <line x1="<?= $padLeft ?>" y1="<?= $yPos ?>" x2="<?= $width - $padRight ?>" y2="<?= $yPos ?>" stroke="#e2e8f0" stroke-dasharray="4 4"/>
            <text x="<?= $padLeft - 10 ?>" y="<?= $yPos + 4 ?>" text-anchor="end" font-family="system-ui, sans-serif" font-size="12" fill="#64748b">
                <?= $yVal ?>
            </text>
        <?php endfor; ?>

        <!-- Barres -->
        <?php foreach ($annees as $idx => $label):
            $val = (int) $nombres[$idx];
            $barH = ($val / $maxVal) * $plotHeight;
            $x = $padLeft + ($idx * $slotWidth) + (($slotWidth - $barWidth) / 2);
            $y = $padTop + $plotHeight - $barH;
            $centerX = $x + ($barWidth / 2);
        ?>
            <rect x="<?= round($x, 2) ?>" y="<?= round($y, 2) ?>" width="<?= round($barWidth, 2) ?>" height="<?= max(2, round($barH, 2)) ?>" rx="6" fill="url(#barGrad)"/>
            <text x="<?= round($centerX, 2) ?>" y="<?= round($y - 8, 2) ?>" text-anchor="middle" font-family="system-ui, sans-serif" font-size="12" font-weight="700" fill="#1e293b">
                <?= $val ?>
            </text>
            <text x="<?= round($centerX, 2) ?>" y="<?= $padTop + $plotHeight + 24 ?>" text-anchor="middle" font-family="system-ui, sans-serif" font-size="12" font-weight="600" fill="#334155" transform="rotate(-30 <?= round($centerX, 2) ?> <?= $padTop + $plotHeight + 24 ?>)">
                <?= htmlspecialchars((string) $label, ENT_QUOTES, 'UTF-8') ?>
            </text>
        <?php endforeach; ?>

        <line x1="<?= $padLeft ?>" y1="<?= $padTop + $plotHeight ?>" x2="<?= $width - $padRight ?>" y2="<?= $padTop + $plotHeight ?>" stroke="#94a3b8" stroke-width="1.5"/>
    </svg>
    <?php
    exit;
}

$pageTitle = 'Statistiques & Graphe des Naissances';

require __DIR__ . '/views/layouts/header.php';
require __DIR__ . '/views/personnes/graphe.php';
require __DIR__ . '/views/layouts/footer.php';
