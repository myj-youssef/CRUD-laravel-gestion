<?php
declare(strict_types=1);

namespace App\Models;

use DateTimeImmutable;
use Exception;

/**
 * Entité métier représentant un enregistrement `Personne`.
 */
final class Personne
{
    public function __construct(
        public readonly ?int $id,
        public readonly string $cin,
        public readonly string $nom,
        public readonly string $prenom,
        public readonly string $email,
        public readonly string $telephone,
        public readonly string $dateNaissance,
        public readonly float $moyenneGenerale,
        public readonly string $mention,
        public readonly ?string $cv = null,
        public readonly ?string $dateCreation = null,
        public readonly ?string $dateModification = null,
    ) {}

    /**
     * Hydrate une entité Personne à partir d'un tableau associatif PDO.
     *
     * @param array<string, mixed> $row
     */
    public static function fromArray(array $row): self
    {
        $moyenne = isset($row['moyenne_generale']) ? (float) $row['moyenne_generale'] : 10.0;
        $mention = !empty($row['mention']) ? (string) $row['mention'] : calculate_mention($moyenne);
        $cvFile  = $row['cv'] ?? $row['fichier_cv'] ?? null;

        return new self(
            id:               isset($row['id']) ? (int) $row['id'] : null,
            cin:              strtoupper(trim((string) ($row['cin'] ?? ''))),
            nom:              trim((string) ($row['nom'] ?? '')),
            prenom:           trim((string) ($row['prenom'] ?? '')),
            email:            strtolower(trim((string) ($row['email'] ?? ''))),
            telephone:        trim((string) ($row['telephone'] ?? '')),
            dateNaissance:    trim((string) ($row['date_naissance'] ?? '')),
            moyenneGenerale:  round($moyenne, 2),
            mention:          $mention,
            cv:               !empty($cvFile) ? (string) $cvFile : null,
            dateCreation:     isset($row['date_creation']) ? (string) $row['date_creation'] : null,
            dateModification: isset($row['date_modification']) ? (string) $row['date_modification'] : null,
        );
    }

    /**
     * Retourne le nom complet formaté (Prénom Nom).
     */
    public function fullName(): string
    {
        return trim($this->prenom . ' ' . $this->nom);
    }

    /**
     * Calcule l'âge actuel à partir de la date de naissance.
     */
    public function age(): ?int
    {
        try {
            $birth = new DateTimeImmutable($this->dateNaissance);
            $today = new DateTimeImmutable('today');
            return $today->diff($birth)->y;
        } catch (Exception) {
            return null;
        }
    }

    /**
     * Vérifie si le fichier PDF du CV existe réellement dans le dossier `uploads/`.
     */
    public function hasValidCvFile(): bool
    {
        if (empty($this->cv)) {
            return false;
        }
        $path = UPLOAD_DIR . basename($this->cv);
        return is_file($path);
    }
}
