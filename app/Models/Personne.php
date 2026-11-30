<?php

namespace App\Models;

use Database\Factories\PersonneFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'cin',
    'nom',
    'prenom',
    'email',
    'telephone',
    'date_naissance',
    'moyenne_generale',
    'mention',
    'cv_path',
])]
class Personne extends Model
{
    /** @use HasFactory<PersonneFactory> */
    use HasFactory;

    public const MENTIONS = ['Très Bien', 'Bien', 'Assez Bien', 'Passable', 'Ajourné'];

    protected function casts(): array
    {
        return [
            'date_naissance' => 'date',
            'moyenne_generale' => 'decimal:2',
        ];
    }

    public static function mentionFor(float $average): string
    {
        return match (true) {
            $average >= 16 => 'Très Bien',
            $average >= 14 => 'Bien',
            $average >= 12 => 'Assez Bien',
            $average >= 10 => 'Passable',
            default => 'Ajourné',
        };
    }

    public function getFullNameAttribute(): string
    {
        return "{$this->prenom} {$this->nom}";
    }

    public function getAgeAttribute(): int
    {
        return $this->date_naissance->age;
    }
}
