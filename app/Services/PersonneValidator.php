<?php
declare(strict_types=1);

namespace App\Services;

use App\Repositories\PersonneRepository;
use DateTime;

/**
 * Service de validation métier pour les formulaires d'ajout et de modification.
 */
final class PersonneValidator
{
    public function __construct(private readonly PersonneRepository $repository) {}

    /**
     * Valide l'ensemble des données du formulaire.
     *
     * @param array<string, mixed> $input
     * @return array{valid: bool, errors: array<string, string>, sanitized: array<string, mixed>}
     */
    public function validate(array $input, bool $isUpdate = false, ?string $currentCin = null): array
    {
        $errors = [];
        $sanitized = [];

        // 1. Validation du CIN
        $cinResult = $this->validateCin((string) ($input['cin'] ?? ''), $isUpdate, $currentCin);
        $sanitized['cin'] = $cinResult['value'];
        if (!$cinResult['valid']) {
            $errors['cin'] = (string) $cinResult['error'];
        }

        // 2. Validation du Nom
        $nomResult = $this->validateName((string) ($input['nom'] ?? ''), 'Nom');
        $sanitized['nom'] = $nomResult['value'];
        if (!$nomResult['valid']) {
            $errors['nom'] = (string) $nomResult['error'];
        }

        // 3. Validation du Prénom
        $prenomResult = $this->validateName((string) ($input['prenom'] ?? ''), 'Prénom');
        $sanitized['prenom'] = $prenomResult['value'];
        if (!$prenomResult['valid']) {
            $errors['prenom'] = (string) $prenomResult['error'];
        }

        // 4. Validation de l'Email
        $emailResult = $this->validateEmail((string) ($input['email'] ?? ''), $isUpdate ? $currentCin : null);
        $sanitized['email'] = $emailResult['value'];
        if (!$emailResult['valid']) {
            $errors['email'] = (string) $emailResult['error'];
        }

        // 5. Validation du Téléphone
        $phoneResult = $this->validateTelephone((string) ($input['telephone'] ?? ''));
        $sanitized['telephone'] = $phoneResult['value'];
        if (!$phoneResult['valid']) {
            $errors['telephone'] = (string) $phoneResult['error'];
        }

        // 6. Validation de la Date de naissance
        $dateResult = $this->validateDateNaissance((string) ($input['date_naissance'] ?? ''));
        $sanitized['date_naissance'] = $dateResult['value'];
        if (!$dateResult['valid']) {
            $errors['date_naissance'] = (string) $dateResult['error'];
        }

        // 7. Validation de la Moyenne Générale (0.00 à 20.00)
        $moyenneResult = $this->validateMoyenne($input['moyenne_generale'] ?? '');
        $sanitized['moyenne_generale'] = $moyenneResult['value'];
        $sanitized['mention'] = calculate_mention((float) $moyenneResult['value']);
        if (!$moyenneResult['valid']) {
            $errors['moyenne_generale'] = (string) $moyenneResult['error'];
        }

        return [
            'valid'     => empty($errors),
            'errors'    => $errors,
            'sanitized' => $sanitized,
        ];
    }

    /**
     * @return array{valid: bool, error: ?string, value: string}
     */
    public function validateCin(string $value, bool $isUpdate = false, ?string $currentCin = null): array
    {
        $cin = strtoupper(trim($value));
        if ($cin === '') {
            return ['valid' => false, 'error' => 'Le numéro de CIN est obligatoire.', 'value' => ''];
        }
        if (!preg_match('/^[A-Z]{1,2}[0-9]{4,8}$/', $cin)) {
            return [
                'valid' => false,
                'error' => 'Format CIN invalide (ex: EE123456, AB12345). 1 à 2 lettres suivies de 4 à 8 chiffres.',
                'value' => $cin,
            ];
        }
        if ($this->repository->cinExists($cin, $isUpdate ? $currentCin : null)) {
            return [
                'valid' => false,
                'error' => "Ce numéro de CIN ({$cin}) est déjà enregistré pour une autre personne.",
                'value' => $cin,
            ];
        }
        return ['valid' => true, 'error' => null, 'value' => $cin];
    }

    /**
     * @return array{valid: bool, error: ?string, value: string}
     */
    public function validateName(string $value, string $fieldLabel): array
    {
        $val = trim($value);
        if ($val === '') {
            return ['valid' => false, 'error' => "Le champ {$fieldLabel} est obligatoire.", 'value' => ''];
        }
        if (mb_strlen($val) < 2 || mb_strlen($val) > 50) {
            return [
                'valid' => false,
                'error' => "Le champ {$fieldLabel} doit contenir entre 2 et 50 caractères.",
                'value' => $val,
            ];
        }
        if (!preg_match("/^[a-zA-ZÀ-ÿ\s'-]+$/u", $val)) {
            return [
                'valid' => false,
                'error' => "Le champ {$fieldLabel} ne doit contenir que des lettres, espaces, tirets ou apostrophes.",
                'value' => $val,
            ];
        }
        return ['valid' => true, 'error' => null, 'value' => $val];
    }

    /**
     * @return array{valid: bool, error: ?string, value: string}
     */
    public function validateEmail(string $value, ?string $excludeCin = null): array
    {
        $email = strtolower(trim($value));
        if ($email === '') {
            return ['valid' => false, 'error' => "L'adresse email est obligatoire.", 'value' => ''];
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return [
                'valid' => false,
                'error' => "L'adresse email n'a pas un format valide (ex: nom.prenom@domaine.ma).",
                'value' => $email,
            ];
        }
        if (strlen($email) > 100) {
            return [
                'valid' => false,
                'error' => "L'adresse email ne doit pas dépasser 100 caractères.",
                'value' => $email,
            ];
        }
        if ($this->repository->emailExists($email, $excludeCin)) {
            return [
                'valid' => false,
                'error' => 'Cette adresse email est déjà associée à une autre personne.',
                'value' => $email,
            ];
        }
        return ['valid' => true, 'error' => null, 'value' => $email];
    }

    /**
     * @return array{valid: bool, error: ?string, value: string}
     */
    public function validateTelephone(string $value): array
    {
        $phone = trim($value);
        if ($phone === '') {
            return ['valid' => false, 'error' => 'Le numéro de téléphone est obligatoire.', 'value' => ''];
        }
        $normalized = (string) preg_replace('/[\s\-\.]/', '', $phone);
        $moroccanPattern = '/^(?:(?:\+|00)212|0)[5-7]\d{8}$/';
        $intlPattern     = '/^\+?[0-9]{8,15}$/';

        if (!preg_match($moroccanPattern, $normalized) && !preg_match($intlPattern, $normalized)) {
            return [
                'valid' => false,
                'error' => 'Numéro de téléphone invalide (ex: 0612345678 ou +212612345678).',
                'value' => $phone,
            ];
        }
        return ['valid' => true, 'error' => null, 'value' => $phone];
    }

    /**
     * @return array{valid: bool, error: ?string, value: string}
     */
    public function validateDateNaissance(string $value, int $minAge = 14, int $maxAge = 120): array
    {
        $dateStr = trim($value);
        if ($dateStr === '') {
            return ['valid' => false, 'error' => 'La date de naissance est obligatoire.', 'value' => ''];
        }

        $d = DateTime::createFromFormat('Y-m-d', $dateStr);
        if (!$d || $d->format('Y-m-d') !== $dateStr) {
            return [
                'valid' => false,
                'error' => 'La date de naissance doit respecter le format AAAA-MM-JJ.',
                'value' => $dateStr,
            ];
        }

        $today = new DateTime('today');
        if ($d > $today) {
            return [
                'valid' => false,
                'error' => 'La date de naissance ne peut pas être située dans le futur.',
                'value' => $dateStr,
            ];
        }

        $age = $today->diff($d)->y;
        if ($age < $minAge) {
            return [
                'valid' => false,
                'error' => "L'âge minimum requis est de {$minAge} ans (âge calculé : {$age} ans).",
                'value' => $dateStr,
            ];
        }
        if ($age > $maxAge) {
            return [
                'valid' => false,
                'error' => "Veuillez saisir une date de naissance réaliste (âge calculé : {$age} ans).",
                'value' => $dateStr,
            ];
        }

        return ['valid' => true, 'error' => null, 'value' => $dateStr];
    }

    /**
     * @return array{valid: bool, error: ?string, value: float}
     */
    public function validateMoyenne(mixed $value): array
    {
        $raw = str_replace(',', '.', trim((string) $value));
        if ($raw === '' || !is_numeric($raw)) {
            return [
                'valid' => false,
                'error' => 'La moyenne générale est obligatoire et doit être un nombre (entre 0 et 20).',
                'value' => 10.0,
            ];
        }
        $moyenne = round((float) $raw, 2);
        if ($moyenne < 0.0 || $moyenne > 20.0) {
            return [
                'valid' => false,
                'error' => 'La moyenne générale doit être comprise entre 0.00 et 20.00.',
                'value' => $moyenne,
            ];
        }
        return ['valid' => true, 'error' => null, 'value' => $moyenne];
    }
}
