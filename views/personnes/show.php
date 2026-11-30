<?php
declare(strict_types=1);

use App\Core\Csrf;
use App\Models\Personne;

/**
 * @var Personne $personne
 */
?>

<div class="page-header">
    <div>
        <h1>Fiche Individuelle — <?= e($personne->fullName()) ?></h1>
        <p class="subtitle">Consultation détaillée du dossier administratif, des résultats académiques et du Curriculum Vitae.</p>
    </div>
    <div class="header-actions">
        <a href="index.php" class="btn btn-secondary">← Retour à la liste</a>
        <a href="modifier.php?cin=<?= urlencode($personne->cin) ?>" class="btn">✏️ Modifier ce dossier</a>
    </div>
</div>

<div class="profile-layout">
    <div class="profile-card">
        <div class="profile-banner">
            <div class="profile-avatar">
                <?= e(mb_strtoupper(mb_substr($personne->prenom, 0, 1) . mb_substr($personne->nom, 0, 1))) ?>
            </div>
            <div>
                <h2 class="profile-title"><?= e($personne->fullName()) ?></h2>
                <div class="profile-badges">
                    <span class="badge-cin">CIN : <?= e($personne->cin) ?></span>
                    <span class="badge <?= e(mention_badge_class($personne->mention)) ?>">
                        Mention <?= e($personne->mention) ?> (<?= number_format($personne->moyenneGenerale, 2) ?>/20)
                    </span>
                </div>
            </div>
        </div>

        <div class="details-grid">
            <div class="detail-item">
                <span class="detail-label">Identifiant CIN</span>
                <strong class="detail-value"><?= e($personne->cin) ?></strong>
            </div>
            <div class="detail-item">
                <span class="detail-label">Référence Interne</span>
                <strong class="detail-value">#<?= e($personne->id ?? '—') ?></strong>
            </div>
            <div class="detail-item">
                <span class="detail-label">Nom de famille</span>
                <strong class="detail-value"><?= e($personne->nom) ?></strong>
            </div>
            <div class="detail-item">
                <span class="detail-label">Prénom</span>
                <strong class="detail-value"><?= e($personne->prenom) ?></strong>
            </div>
            <div class="detail-item">
                <span class="detail-label">Adresse Email</span>
                <strong class="detail-value">
                    <a href="mailto:<?= e($personne->email) ?>" class="email-link"><?= e($personne->email) ?></a>
                </strong>
            </div>
            <div class="detail-item">
                <span class="detail-label">Téléphone</span>
                <strong class="detail-value"><?= e($personne->telephone) ?></strong>
            </div>
            <div class="detail-item">
                <span class="detail-label">Date de naissance</span>
                <strong class="detail-value">
                    <?= e($personne->dateNaissance) ?>
                    <?php if ($personne->age() !== null): ?>
                        <span class="age-pill"><?= $personne->age() ?> ans</span>
                    <?php endif; ?>
                </strong>
            </div>
            <div class="detail-item">
                <span class="detail-label">Moyenne Générale &amp; Mention</span>
                <strong class="detail-value">
                    <?= number_format($personne->moyenneGenerale, 2) ?> / 20
                    <span class="badge <?= e(mention_badge_class($personne->mention)) ?>">
                        <?= e($personne->mention) ?>
                    </span>
                </strong>
            </div>
            <div class="detail-item">
                <span class="detail-label">Date de création</span>
                <strong class="detail-value"><?= e($personne->dateCreation ?? '—') ?></strong>
            </div>
            <div class="detail-item">
                <span class="detail-label">Dernière mise à jour</span>
                <strong class="detail-value"><?= e($personne->dateModification ?? '—') ?></strong>
            </div>
        </div>

        <div class="profile-footer-actions">
            <form method="POST" action="supprimer.php" onsubmit="return confirm('Confirmer la suppression définitive de ce dossier ?');">
                <?= Csrf::field() ?>
                <input type="hidden" name="cin" value="<?= e($personne->cin) ?>">
                <button type="submit" class="btn btn-danger">🗑️ Supprimer ce dossier</button>
            </form>
        </div>
    </div>

    <!-- Panneau d'aperçu du CV PDF -->
    <div class="cv-preview-card">
        <div class="cv-preview-header">
            <h3>📄 Curriculum Vitae (PDF)</h3>
            <?php if ($personne->hasValidCvFile()): ?>
                <a href="uploads/<?= rawurlencode(basename((string) $personne->cv)) ?>" download class="btn btn-sm">
                    ⬇️ Télécharger le PDF
                </a>
            <?php endif; ?>
        </div>

        <?php if ($personne->hasValidCvFile()): ?>
            <iframe
                src="uploads/<?= rawurlencode(basename((string) $personne->cv)) ?>"
                class="cv-iframe"
                title="Aperçu du CV PDF de <?= e($personne->fullName()) ?>"
            ></iframe>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-icon">📄</div>
                <p>Aucun fichier CV PDF n'est actuellement associé à ce dossier.</p>
                <div style="margin-top: 12px;">
                    <a href="modifier.php?cin=<?= urlencode($personne->cin) ?>" class="btn btn-secondary btn-sm">
                        📎 Téléverser un CV maintenant
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
