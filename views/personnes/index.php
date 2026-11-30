<?php
declare(strict_types=1);

use App\Core\Csrf;
use App\Models\Personne;

/**
 * @var array<Personne> $personnes
 * @var array<string, mixed> $stats
 * @var \App\Core\Paginator $paginator
 * @var string $search
 * @var string $mentionFilter
 * @var string $sortBy
 * @var string $sortDir
 */

$buildQueryUrl = static function (array $overrides = []) use ($search, $mentionFilter, $sortBy, $sortDir, $paginator): string {
    $params = array_filter([
        'q'       => $search,
        'mention' => $mentionFilter,
        'sort'    => $sortBy,
        'dir'     => $sortDir,
        'page'    => $paginator->currentPage,
    ], static fn($v) => $v !== '' && $v !== null);

    foreach ($overrides as $k => $v) {
        if ($v === '' || $v === null) {
            unset($params[$k]);
        } else {
            $params[$k] = $v;
        }
    }
    $qs = http_build_query($params);
    return 'index.php' . ($qs !== '' ? '?' . $qs : '');
};
?>

<div class="page-header">
    <div>
        <h1>Annuaire des Dossiers Enregistrés</h1>
        <p class="subtitle">Gestion centralisée des candidats et étudiants avec validation CIN, suivi des mentions et CV PDF sécurisés.</p>
    </div>
    <div class="header-actions">
        <form method="POST" action="peupler.php" class="inline-form" onsubmit="return confirm('Voulez-vous générer 15 dossiers de démonstration réalistes ?');">
            <?= Csrf::field() ?>
            <input type="hidden" name="nombre" value="15">
            <button type="submit" class="btn btn-secondary" title="Peupler la base avec des données réalistes">
                ⚡ Peupler (+15)
            </button>
        </form>
        <a href="graphe.php" class="btn btn-emerald">
            📊 Graphe des naissances
        </a>
        <a href="ajouter.php" class="btn">
            ➕ Ajouter une personne
        </a>
    </div>
</div>

<!-- Cartes KPI synthétiques -->
<div class="kpi-grid">
    <div class="kpi-card">
        <span class="kpi-label">Total Enregistrés</span>
        <strong class="kpi-value"><?= (int) $stats['total'] ?></strong>
        <span class="kpi-meta">Dossiers actifs en base</span>
    </div>
    <div class="kpi-card">
        <span class="kpi-label">Moyenne Générale</span>
        <strong class="kpi-value"><?= number_format((float) $stats['avg_moyenne'], 2) ?> <small>/ 20</small></strong>
        <span class="kpi-meta">Min: <?= number_format((float) $stats['min_moyenne'], 2) ?> • Max: <?= number_format((float) $stats['max_moyenne'], 2) ?></span>
    </div>
    <div class="kpi-card">
        <span class="kpi-label">Taux de Réussite (≥ 10)</span>
        <?php
            $totalCount = max(1, (int) $stats['total']);
            $admisCount = $totalCount - (int) ($stats['mentions']['Ajourné'] ?? 0);
            $reussitePct = $stats['total'] > 0 ? round(($admisCount / $totalCount) * 100, 1) : 0;
        ?>
        <strong class="kpi-value"><?= $reussitePct ?>%</strong>
        <span class="kpi-meta"><?= (int) ($stats['mentions']['Très Bien'] ?? 0) ?> mentions Très Bien</span>
    </div>
    <div class="kpi-card">
        <span class="kpi-label">Dossiers avec CV PDF</span>
        <strong class="kpi-value"><?= (int) $stats['with_cv'] ?></strong>
        <span class="kpi-meta">Stockés dans <code>uploads/</code></span>
    </div>
</div>

<!-- Barre de recherche, filtrage par mention et tri -->
<div class="table-toolbar">
    <form method="GET" action="index.php" class="search-form">
        <input
            type="text"
            name="q"
            value="<?= e($search) ?>"
            placeholder="Rechercher par CIN, nom, prénom, email ou téléphone..."
            aria-label="Rechercher"
        >
        <select name="mention" aria-label="Filtrer par mention">
            <option value="">Toutes les mentions</option>
            <?php foreach (['Très Bien', 'Bien', 'Assez Bien', 'Passable', 'Ajourné'] as $m): ?>
                <option value="<?= e($m) ?>" <?= $mentionFilter === $m ? 'selected' : '' ?>>
                    Mention : <?= e($m) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <select name="sort" aria-label="Trier par">
            <option value="date_creation" <?= $sortBy === 'date_creation' ? 'selected' : '' ?>>Plus récents</option>
            <option value="nom" <?= $sortBy === 'nom' ? 'selected' : '' ?>>Nom (A-Z)</option>
            <option value="moyenne_generale" <?= $sortBy === 'moyenne_generale' ? 'selected' : '' ?>>Moyenne générale</option>
            <option value="date_naissance" <?= $sortBy === 'date_naissance' ? 'selected' : '' ?>>Date de naissance</option>
            <option value="cin" <?= $sortBy === 'cin' ? 'selected' : '' ?>>Numéro CIN</option>
        </select>
        <select name="dir" aria-label="Ordre de tri">
            <option value="DESC" <?= strtoupper($sortDir) === 'DESC' ? 'selected' : '' ?>>Décroissant ↓</option>
            <option value="ASC" <?= strtoupper($sortDir) === 'ASC' ? 'selected' : '' ?>>Croissant ↑</option>
        </select>
        <button type="submit" class="btn btn-sm">Filtrer</button>
        <?php if ($search !== '' || $mentionFilter !== ''): ?>
            <a href="index.php" class="btn btn-secondary btn-sm">Réinitialiser</a>
        <?php endif; ?>
    </form>

    <div class="toolbar-summary">
        Affichage de <strong><?= count($personnes) ?></strong> sur <strong><?= $paginator->totalItems ?></strong> résultat(s)
    </div>
</div>

<!-- Tableau principal -->
<div class="table-responsive">
    <table>
        <thead>
            <tr>
                <th>CIN</th>
                <th>Nom Complet</th>
                <th>Contact</th>
                <th>Naissance &amp; Âge</th>
                <th>Moyenne &amp; Mention</th>
                <th>CV (PDF)</th>
                <th class="text-right">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($personnes)): ?>
                <tr>
                    <td colspan="7">
                        <div class="empty-state">
                            <div class="empty-icon">📂</div>
                            <h3>Aucun dossier trouvé</h3>
                            <p>Aucun enregistrement ne correspond à vos critères de recherche actuels.</p>
                            <div style="margin-top: 14px;">
                                <a href="ajouter.php" class="btn btn-sm">➕ Créer un premier dossier</a>
                            </div>
                        </div>
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($personnes as $p): ?>
                    <tr>
                        <td>
                            <span class="badge-cin"><?= e($p->cin) ?></span>
                        </td>
                        <td>
                            <div class="user-cell">
                                <a href="show.php?cin=<?= urlencode($p->cin) ?>" class="user-name-link">
                                    <?= e($p->fullName()) ?>
                                </a>
                                <?php if ($p->id !== null): ?>
                                    <span class="user-id-sub">Réf #<?= $p->id ?></span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td>
                            <div class="contact-cell">
                                <a href="mailto:<?= e($p->email) ?>" class="email-link"><?= e($p->email) ?></a>
                                <span class="phone-sub">📞 <?= e($p->telephone) ?></span>
                            </div>
                        </td>
                        <td>
                            <div class="date-cell">
                                <span><?= e($p->dateNaissance) ?></span>
                                <?php if ($p->age() !== null): ?>
                                    <span class="age-pill"><?= $p->age() ?> ans</span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td>
                            <div class="grade-cell">
                                <strong class="grade-score"><?= number_format($p->moyenneGenerale, 2) ?>/20</strong>
                                <span class="badge <?= e(mention_badge_class($p->mention)) ?>">
                                    <?= e($p->mention) ?>
                                </span>
                            </div>
                        </td>
                        <td>
                            <?php if ($p->hasValidCvFile()): ?>
                                <a href="uploads/<?= rawurlencode((string) basename((string) $p->cv)) ?>" target="_blank" rel="noopener" class="badge badge-pdf">
                                    📄 Voir CV
                                </a>
                            <?php else: ?>
                                <span class="badge badge-none">Non fourni</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-right">
                            <div class="action-links">
                                <a href="show.php?cin=<?= urlencode($p->cin) ?>" class="action-view" title="Consulter la fiche détaillée">
                                    👁️ Fiche
                                </a>
                                <a href="modifier.php?cin=<?= urlencode($p->cin) ?>" class="action-edit" title="Modifier ce dossier">
                                    ✏️ Modifier
                                </a>
                                <form method="POST" action="supprimer.php" class="inline-form" onsubmit="return confirm('Confirmer la suppression définitive de <?= e(addslashes($p->fullName())) ?> (CIN : <?= e($p->cin) ?>) ?');">
                                    <?= Csrf::field() ?>
                                    <input type="hidden" name="cin" value="<?= e($p->cin) ?>">
                                    <button type="submit" class="action-delete" title="Supprimer ce dossier">
                                        🗑️ Supprimer
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Pagination -->
<?php if ($paginator->totalPages > 1): ?>
    <nav class="pagination" aria-label="Pagination des dossiers">
        <?php if ($paginator->hasPrevious()): ?>
            <a href="<?= e($buildQueryUrl(['page' => $paginator->previousPage()])) ?>" class="page-link">← Précédent</a>
        <?php else: ?>
            <span class="page-link disabled">← Précédent</span>
        <?php endif; ?>

        <div class="page-numbers">
            <?php foreach ($paginator->pageRange(2) as $pageNum): ?>
                <a
                    href="<?= e($buildQueryUrl(['page' => $pageNum])) ?>"
                    class="page-link <?= $pageNum === $paginator->currentPage ? 'active' : '' ?>"
                >
                    <?= $pageNum ?>
                </a>
            <?php endforeach; ?>
        </div>

        <?php if ($paginator->hasNext()): ?>
            <a href="<?= e($buildQueryUrl(['page' => $paginator->nextPage()])) ?>" class="page-link">Suivant →</a>
        <?php else: ?>
            <span class="page-link disabled">Suivant →</span>
        <?php endif; ?>
    </nav>
<?php endif; ?>
