<?php
declare(strict_types=1);

/**
 * Contrôleur Frontal : Modification sécurisée d'une personne existante.
 * Compatible avec `?cin=...` et `?id=...`.
 */

require_once __DIR__ . '/app/bootstrap.php';

use App\Config\Database;
use App\Core\Csrf;
use App\Core\Flash;
use App\Repositories\PersonneRepository;
use App\Services\CvUploadService;
use App\Services\PersonneValidator;

$pdo           = Database::getConnection();
$repository    = new PersonneRepository($pdo);
$validator     = new PersonneValidator($repository);
$uploadService = new CvUploadService();

$identifier = trim((string) ($_GET['cin'] ?? $_GET['id'] ?? $_POST['cin'] ?? ''));
if ($identifier === '') {
    Flash::set('warning', 'Veuillez sélectionner un dossier valide à modifier.');
    redirect('index.php');
}

$personne = $repository->findByIdentifier($identifier);
if ($personne === null) {
    Flash::set('danger', "Aucun dossier trouvé pour l'identifiant « {$identifier} ».");
    redirect('index.php');
}

$isEdit     = true;
$existingCv = $personne->cv;
$errors     = [];
$formData   = [
    'cin'              => $personne->cin,
    'nom'              => $personne->nom,
    'prenom'           => $personne->prenom,
    'email'            => $personne->email,
    'telephone'        => $personne->telephone,
    'date_naissance'   => $personne->dateNaissance,
    'moyenne_generale' => number_format($personne->moyenneGenerale, 2, '.', ''),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
        $errors['csrf'] = 'Erreur de sécurité : jeton CSRF invalide ou expiré.';
    } else {
        // Le CIN reste verrouillé sur la clé primaire d'origine
        $_POST['cin'] = $personne->cin;

        $validation = $validator->validate($_POST, true, $personne->cin);
        $formData   = $validation['sanitized'];
        $errors     = $validation['errors'];

        if ($validation['valid']) {
            $uploadResult = $uploadService->handleUpload(
                file:         $_FILES['cv'] ?? [],
                cin:          $personne->cin,
                existingFile: $existingCv,
                required:     false
            );

            if (!$uploadResult['success']) {
                $errors['cv'] = (string) $uploadResult['error'];
            } else {
                $formData['cv'] = $uploadResult['filename'];
                if ($repository->update($personne->cin, $formData)) {
                    Flash::set(
                        'success',
                        sprintf(
                            "Le dossier de %s %s (CIN : %s) a été mis à jour avec succès.",
                            $formData['prenom'],
                            $formData['nom'],
                            $personne->cin
                        )
                    );
                    redirect('index.php');
                } else {
                    $errors['general'] = 'Erreur lors de la mise à jour en base de données.';
                }
            }
        }
    }
}

$pageTitle = 'Modifier ' . $personne->fullName();

require __DIR__ . '/views/layouts/header.php';
require __DIR__ . '/views/personnes/form.php';
require __DIR__ . '/views/layouts/footer.php';
