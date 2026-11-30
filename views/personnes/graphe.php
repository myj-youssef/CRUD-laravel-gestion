<?php
declare(strict_types=1);

/**
 * Vue analytique complète :
 * - Intègre l'image générée côté serveur (`graphe.php?format=image`) compatible GD/SVG/JpGraph
 * - Intègre également des barres de répartition visuelles par année de naissance et par mention académique.
 *
 * @var array<string, mixed> $stats
 */

$byYear   = $stats['by_year'] ?? [];
$mentions = $stats['mentions'] ?? [];
$maxYearCount = !empty($byYear) ? max($byYear) : 1;
$totalRecords = max(1, (int) ($stats['total'] ?? 0));
?>

<div class="page-header">
    <div>
        <h1>Statistiques &amp; Répartition des Naissances</h1>
        <p class="subtitle">Analyse démographique par année de naissance et répartition académique par mention.</p>
    </div>
    <div class="header-actions">
        <a href="index.php" class="btn btn-secondary">← Retour à l'annuaire</a>
    </div>
</div>

<div class="kpi-grid">
    <div class="kpi-card">
        <span class="kpi-label">Effectif Total</span>
        <strong class="kpi-value"><?= (int) $stats['total'] ?></strong>
        <span class="kpi-meta">Personnes analysées</span>
    </div>
    <div class="kpi-card">
        <span class="kpi-label">Moyenne Globale</span>
        <strong class="kpi-value"><?= number_format((float) $stats['avg_moyenne'], 2) ?> <small>/ 20</small></strong>
        <span class="kpi-meta">Sur l'ensemble de la promotion</span>
    </div>
    <div class="kpi-card">
        <span class="kpi-label">Meilleure Note</span>
        <strong class="kpi-value"><?= number_format((float) $stats['max_moyenne'], 2) ?> <small>/ 20</small></strong>
        <span class="kpi-meta">Note maximale enregistrée</span>
    </div>
    <div class="kpi-card">
        <span class="kpi-label">Années représentées</span>
        <strong class="kpi-value"><?= count($byYear) ?></strong>
        <span class="kpi-meta">Cohortes d'années de naissance</span>
    </div>
</div>

<!-- Graphique généré côté serveur en PHP (compatible TP JpGraph / GD / SVG) -->
<div class="chart-card" style="margin-bottom: 24px;">
    <div class="chart-card-header">
        <h2>📈 Graphique Serveur PHP : Répartition par Année de Naissance</h2>
        <a href="graphe.php?format=image" target="_blank" class="btn btn-secondary btn-sm">
            🖼️ Ouvrir l'image brute
        </a>
    </div>
    <div class="server-chart-wrapper">
        <img
            src="graphe.php?format=image"
            alt="Graphique de répartition des utilisateurs par année de naissance"
            class="server-chart-img"
        >
    </div>
</div>

<div class="analytics-grid">
    <!-- Répartition détaillée par année de naissance -->
    <div class="chart-card">
        <h2>📅 Détail par Année de Naissance</h2>
        <?php if (empty($byYear)): ?>
            <div class="empty-state">
                <p>Aucune donnée disponible pour le moment.</p>
            </div>
        <?php else: ?>
            <div class="bar-list">
                <?php foreach ($byYear as $annee => $nombre): ?>
                    <?php $pct = round(($nombre / $maxYearCount) * 100, 1); ?>
                    <div class="bar-row">
                        <span class="bar-label"><?= e((string) $annee) ?></span>
                        <div class="bar-track">
                            <div class="bar-fill" style="width: <?= $pct ?>%;"></div>
                        </div>
                        <strong class="bar-count"><?= (int) $nombre ?> pers.</strong>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Répartition par mention académique -->
    <div class="chart-card">
        <h2>🎓 Répartition par Mention Académique</h2>
        <div class="bar-list">
            <?php foreach ($mentions as $mentionLabel => $count): ?>
                <?php $pctMention = $stats['total'] > 0 ? round(($count / $totalRecords) * 100, 1) : 0; ?>
                <div class="bar-row">
                    <span class="bar-label">
                        <span class="badge <?= e(mention_badge_class((string) $mentionLabel)) ?>">
                            <?= e((string) $mentionLabel) ?>
                        </span>
                    </span>
                    <div class="bar-track">
                        <div class="bar-fill bar-fill-emerald" style="width: <?= $pctMention ?>%;"></div>
                    </div>
                    <strong class="bar-count"><?= (int) $count ?> (<?= $pctMention ?>%)</strong>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
