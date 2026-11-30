<?php
declare(strict_types=1);

/**
 * Contrôleur Frontal : Ajout sécurisé d'une nouvelle personne.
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

$isEdit     = false;
$existingCv = null;
$errors     = [];
$formData   = [
    'cin'              => '',
    'nom'              => '',
    'prenom'           => '',
    'email'            => '',
    'telephone'        => '',
    'date_naissance'   => '',
    'moyenne_generale' => '12.00',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
        $errors['csrf'] = 'Erreur de sécurité : jeton CSRF invalide ou expiré. Veuillez réessayer.';
    } else {
        $validation = $validator->validate($_POST, false);
        $formData   = $validation['sanitized'];
        $errors     = $validation['errors'];

        if ($validation['valid']) {
            $uploadResult = $uploadService->handleUpload(
                file:         $_FILES['cv'] ?? [],
                cin:          (string) $formData['cin'],
                existingFile: null,
                required:     false
            );

            if (!$uploadResult['success']) {
                $errors['cv'] = (string) $uploadResult['error'];
            } else {
                $formData['cv'] = $uploadResult['filename'];
                if ($repository->create($formData)) {
                    Flash::set(
                        'success',
                        sprintf(
                            "Le dossier de %s %s (CIN : %s — Mention : %s) a été enregistré avec succès.",
                            $formData['prenom'],
                            $formData['nom'],
                            $formData['cin'],
                            $formData['mention']
                        )
                    );
                    redirect('index.php');
                } else {
                    $errors['general'] = "Une erreur technique est survenue lors de l'enregistrement en base de données.";
                }
            }
        }
    }
}

$pageTitle = 'Ajouter une Personne';

require __DIR__ . '/views/layouts/header.php';
require __DIR__ . '/views/personnes/form.php';
require __DIR__ . '/views/layouts/footer.php';
