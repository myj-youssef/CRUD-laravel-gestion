<?php
declare(strict_types=1);

use App\Core\Csrf;

/**
 * Formulaire unifié et persistant ("sticky form") pour l'ajout et la modification.
 *
 * @var bool $isEdit
 * @var array<string, mixed> $formData
 * @var array<string, string> $errors
 * @var ?string $existingCv
 */

$formAction = $isEdit
    ? 'modifier.php?cin=' . urlencode((string) ($formData['cin'] ?? ''))
    : 'ajouter.php';
?>

<div class="page-header">
    <div>
        <h1><?= $isEdit ? 'Modifier le dossier — CIN ' . e($formData['cin'] ?? '') : 'Ajouter une nouvelle personne' ?></h1>
        <p class="subtitle">
            <?= $isEdit
                ? 'Mettez à jour les informations personnelles, la moyenne académique ou remplacez le CV PDF.'
                : 'Remplissez le formulaire ci-dessous. Tous les champs marqués d'une astérisque (*) sont contrôlés côté serveur.' ?>
        </p>
    </div>
    <div>
        <a href="index.php" class="btn btn-secondary">← Retour à la liste</a>
    </div>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger" role="alert">
        <span class="alert-icon">⚠️</span>
        <div class="alert-content">
            <strong>Veuillez corriger les erreurs suivantes avant de continuer :</strong>
            <ul class="error-list">
                <?php foreach ($errors as $err): ?>
                    <li><?= e($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
<?php endif; ?>

<div class="form-card">
    <form method="POST" action="<?= e($formAction) ?>" enctype="multipart/form-data" novalidate>
        <?= Csrf::field() ?>

        <div class="form-grid">
            <!-- CIN -->
            <div class="form-group">
                <label for="cin">
                    <span>Numéro de CIN <span class="required">*</span></span>
                    <?php if ($isEdit): ?>
                        <span class="field-hint">Clé primaire non modifiable</span>
                    <?php endif; ?>
                </label>
                <input
                    type="text"
                    id="cin"
                    name="cin"
                    value="<?= e($formData['cin'] ?? '') ?>"
                    placeholder="Ex: EE123456 ou AB12345"
                    <?= $isEdit ? 'readonly' : 'required' ?>
                    class="<?= isset($errors['cin']) ? 'has-error' : '' ?>"
                >
                <?php if (isset($errors['cin'])): ?>
                    <span class="field-error"><?= e($errors['cin']) ?></span>
                <?php else: ?>
                    <span class="field-hint">1 à 2 lettres majuscules suivies de 4 à 8 chiffres.</span>
                <?php endif; ?>
            </div>

            <!-- Date de naissance -->
            <div class="form-group">
                <label for="date_naissance">
                    <span>Date de naissance <span class="required">*</span></span>
                </label>
                <input
                    type="date"
                    id="date_naissance"
                    name="date_naissance"
                    value="<?= e($formData['date_naissance'] ?? '') ?>"
                    required
                    class="<?= isset($errors['date_naissance']) ? 'has-error' : '' ?>"
                >
                <?php if (isset($errors['date_naissance'])): ?>
                    <span class="field-error"><?= e($errors['date_naissance']) ?></span>
                <?php else: ?>
                    <span class="field-hint">Âge requis entre 14 et 120 ans.</span>
                <?php endif; ?>
            </div>

            <!-- Nom -->
            <div class="form-group">
                <label for="nom">
                    <span>Nom <span class="required">*</span></span>
                </label>
                <input
                    type="text"
                    id="nom"
                    name="nom"
                    value="<?= e($formData['nom'] ?? '') ?>"
                    placeholder="Ex: El Alaoui"
                    required
                    class="<?= isset($errors['nom']) ? 'has-error' : '' ?>"
                >
                <?php if (isset($errors['nom'])): ?>
                    <span class="field-error"><?= e($errors['nom']) ?></span>
                <?php endif; ?>
            </div>

            <!-- Prénom -->
            <div class="form-group">
                <label for="prenom">
                    <span>Prénom <span class="required">*</span></span>
                </label>
                <input
                    type="text"
                    id="prenom"
                    name="prenom"
                    value="<?= e($formData['prenom'] ?? '') ?>"
                    placeholder="Ex: Youssef"
                    required
                    class="<?= isset($errors['prenom']) ? 'has-error' : '' ?>"
                >
                <?php if (isset($errors['prenom'])): ?>
                    <span class="field-error"><?= e($errors['prenom']) ?></span>
                <?php endif; ?>
            </div>

            <!-- Email -->
            <div class="form-group">
                <label for="email">
                    <span>Adresse Email <span class="required">*</span></span>
                </label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    value="<?= e($formData['email'] ?? '') ?>"
                    placeholder="Ex: youssef.elalaoui@example.ma"
                    required
                    class="<?= isset($errors['email']) ? 'has-error' : '' ?>"
                >
                <?php if (isset($errors['email'])): ?>
                    <span class="field-error"><?= e($errors['email']) ?></span>
                <?php else: ?>
                    <span class="field-hint">Doit être unique dans la base de données.</span>
                <?php endif; ?>
            </div>

            <!-- Téléphone -->
            <div class="form-group">
                <label for="telephone">
                    <span>Téléphone <span class="required">*</span></span>
                </label>
                <input
                    type="tel"
                    id="telephone"
                    name="telephone"
                    value="<?= e($formData['telephone'] ?? '') ?>"
                    placeholder="Ex: 0612345678 ou +212612345678"
                    required
                    class="<?= isset($errors['telephone']) ? 'has-error' : '' ?>"
                >
                <?php if (isset($errors['telephone'])): ?>
                    <span class="field-error"><?= e($errors['telephone']) ?></span>
                <?php endif; ?>
            </div>

            <!-- Moyenne Générale -->
            <div class="form-group">
                <label for="moyenne_generale">
                    <span>Moyenne Générale (/20) <span class="required">*</span></span>
                    <span class="field-hint">Calcul automatique de la mention</span>
                </label>
                <input
                    type="number"
                    step="0.01"
                    min="0"
                    max="20"
                    id="moyenne_generale"
                    name="moyenne_generale"
                    value="<?= e($formData['moyenne_generale'] ?? '12.00') ?>"
                    required
                    class="<?= isset($errors['moyenne_generale']) ? 'has-error' : '' ?>"
                >
                <?php if (isset($errors['moyenne_generale'])): ?>
                    <span class="field-error"><?= e($errors['moyenne_generale']) ?></span>
                <?php else: ?>
                    <span class="field-hint">Barème : ≥16 Très Bien • ≥14 Bien • ≥12 Assez Bien • ≥10 Passable.</span>
                <?php endif; ?>
            </div>

            <!-- Téléversement CV (PDF) -->
            <div class="form-group">
                <label for="cv">
                    <span>Curriculum Vitae (Format PDF)</span>
                    <span class="field-hint">Max 3 Mo</span>
                </label>
                <input
                    type="file"
                    id="cv"
                    name="cv"
                    accept=".pdf,application/pdf"
                    class="<?= isset($errors['cv']) ? 'has-error' : '' ?>"
                >
                <?php if (isset($errors['cv'])): ?>
                    <span class="field-error"><?= e($errors['cv']) ?></span>
                <?php endif; ?>

                <?php if (!empty($existingCv)): ?>
                    <div class="current-file-badge">
                        <span>📎 CV actuel :</span>
                        <a href="uploads/<?= rawurlencode(basename($existingCv)) ?>" target="_blank" rel="noopener" class="badge badge-pdf">
                            <?= e(basename($existingCv)) ?>
                        </a>
                        <span class="field-hint">(Laissez vide pour conserver ce fichier)</span>
                    </div>
                <?php endif; ?>
            </div>

            <div class="form-actions">
                <a href="index.php" class="btn btn-secondary">Annuler</a>
                <button type="submit" class="btn">
                    <?= $isEdit ? '💾 Enregistrer les modifications' : '✅ Créer le dossier' ?>
                </button>
            </div>
        </div>
    </form>
</div>
