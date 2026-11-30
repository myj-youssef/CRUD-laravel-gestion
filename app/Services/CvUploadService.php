<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Service sécurisé de gestion des téléversements et suppressions de fichiers CV (PDF).
 */
final class CvUploadService
{
    /**
     * Valide et stocke un fichier PDF téléversé.
     *
     * @param array<string, mixed> $file Tableau issu de `$_FILES['cv']`
     * @return array{success: bool, filename: ?string, error: ?string}
     */
    public function handleUpload(
        array $file,
        string $cin,
        ?string $existingFile = null,
        bool $required = false
    ): array {
        if (!isset($file['error']) || (int) $file['error'] === UPLOAD_ERR_NO_FILE) {
            if ($required && empty($existingFile)) {
                return [
                    'success'  => false,
                    'filename' => null,
                    'error'    => 'Le fichier du CV (au format PDF) est obligatoire.',
                ];
            }
            return [
                'success'  => true,
                'filename' => $existingFile,
                'error'    => null,
            ];
        }

        $errorCode = (int) $file['error'];
        if ($errorCode !== UPLOAD_ERR_OK) {
            $uploadErrors = [
                UPLOAD_ERR_INI_SIZE   => 'Le fichier dépasse la limite autorisée par le serveur (upload_max_filesize).',
                UPLOAD_ERR_FORM_SIZE  => 'Le fichier dépasse la taille maximale autorisée par le formulaire.',
                UPLOAD_ERR_PARTIAL    => "Le fichier n'a été que partiellement téléversé.",
                UPLOAD_ERR_NO_TMP_DIR => 'Répertoire temporaire manquant sur le serveur.',
                UPLOAD_ERR_CANT_WRITE => "Échec de l'écriture du fichier sur le disque.",
                UPLOAD_ERR_EXTENSION  => 'Une extension PHP a interrompu le téléversement.',
            ];
            return [
                'success'  => false,
                'filename' => null,
                'error'    => $uploadErrors[$errorCode] ?? 'Erreur lors du téléversement du fichier.',
            ];
        }

        $fileSize = (int) ($file['size'] ?? 0);
        if ($fileSize <= 0 || $fileSize > MAX_FILE_SIZE) {
            $maxMb = round(MAX_FILE_SIZE / (1024 * 1024), 1);
            return [
                'success'  => false,
                'filename' => null,
                'error'    => "La taille du fichier PDF ne doit pas dépasser {$maxMb} Mo.",
            ];
        }

        $originalName = (string) ($file['name'] ?? '');
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if ($extension !== 'pdf') {
            return [
                'success'  => false,
                'filename' => null,
                'error'    => 'Seuls les documents au format PDF (.pdf) sont acceptés.',
            ];
        }

        $tmpName = (string) ($file['tmp_name'] ?? '');
        if (function_exists('finfo_open') && is_file($tmpName)) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = $finfo ? finfo_file($finfo, $tmpName) : '';
            if ($finfo) {
                finfo_close($finfo);
            }
            if ($mimeType !== 'application/pdf') {
                return [
                    'success'  => false,
                    'filename' => null,
                    'error'    => "Le contenu réel du fichier n'est pas un PDF valide (type détecté : {$mimeType}).",
                ];
            }
        }

        if (!is_dir(UPLOAD_DIR) && !mkdir(UPLOAD_DIR, 0755, true) && !is_dir(UPLOAD_DIR)) {
            return [
                'success'  => false,
                'filename' => null,
                'error'    => 'Impossible de créer le dossier de stockage des CV.',
            ];
        }

        $sanitizedCin = preg_replace('/[^A-Za-z0-9]/', '', strtoupper($cin)) ?: 'USER';
        $uniqueToken  = bin2hex(random_bytes(6));
        $newFilename  = sprintf('cv_%s_%d_%s.pdf', $sanitizedCin, time(), $uniqueToken);
        $destination  = UPLOAD_DIR . $newFilename;

        if (!move_uploaded_file($tmpName, $destination)) {
            return [
                'success'  => false,
                'filename' => null,
                'error'    => "Impossible d'enregistrer le fichier PDF dans le dossier uploads/.",
            ];
        }

        // Nettoyage de l'ancien CV si ce n'est pas un fichier de démonstration partagé
        if (!empty($existingFile) && $existingFile !== $newFilename) {
            $this->deleteFileIfNotSample($existingFile);
        }

        return [
            'success'  => true,
            'filename' => $newFilename,
            'error'    => null,
        ];
    }

    /**
     * Supprime proprement un fichier CV du disque (en préservant les fichiers sample initiaux).
     */
    public function deleteFileIfNotSample(?string $filename): void
    {
        if (empty($filename)) {
            return;
        }
        $base = basename($filename);
        if (str_ends_with($base, '_sample.pdf')) {
            return;
        }
        $filePath = UPLOAD_DIR . $base;
        if (is_file($filePath)) {
            @unlink($filePath);
        }
    }
}
