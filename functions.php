<?php
declare(strict_types=1);

/**
 * Façade procédurale de compatibilité vers les classes orientées objet (`App\Core` & `App\Services`).
 * Permet aux scripts procéduraux ou tests unitaires du cours d'appeler directement ces fonctions.
 */

require_once __DIR__ . '/app/bootstrap.php';

use App\Config\Database;
use App\Core\Csrf;
use App\Core\Flash;
use App\Repositories\PersonneRepository;
use App\Services\CvUploadService;
use App\Services\PersonneValidator;

function set_flash(string $type, string $message): void
{
    Flash::set($type, $message);
}

function get_flash(): ?array
{
    return Flash::get();
}

function get_csrf_token(): string
{
    return Csrf::token();
}

function verify_csrf_token(?string $token): bool
{
    return Csrf::verify($token);
}

function clean_string(?string $val): string
{
    return trim($val ?? '');
}

function validate_nom_prenom(string $value, string $fieldLabel): array
{
    $validator = new PersonneValidator(new PersonneRepository(Database::getConnection()));
    return $validator->validateName($value, $fieldLabel);
}

function validate_cin(string $value, ?PDO $pdo = null, bool $isUpdate = false, ?string $currentCin = null): array
{
    $validator = new PersonneValidator(new PersonneRepository($pdo ?? Database::getConnection()));
    return $validator->validateCin($value, $isUpdate, $currentCin);
}

function validate_email(string $value, ?PDO $pdo = null, bool $isUpdate = false, ?string $currentCin = null): array
{
    $validator = new PersonneValidator(new PersonneRepository($pdo ?? Database::getConnection()));
    return $validator->validateEmail($value, $isUpdate ? $currentCin : null);
}

function validate_telephone(string $value): array
{
    $validator = new PersonneValidator(new PersonneRepository(Database::getConnection()));
    return $validator->validateTelephone($value);
}

function validate_date_naissance(string $value, int $minAge = 14, int $maxAge = 120): array
{
    $validator = new PersonneValidator(new PersonneRepository(Database::getConnection()));
    return $validator->validateDateNaissance($value, $minAge, $maxAge);
}

function handle_cv_upload(array $file, string $cin, ?string $existingFile = null, bool $required = false): array
{
    $service = new CvUploadService();
    return $service->handleUpload($file, $cin, $existingFile, $required);
}
