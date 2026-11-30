<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['cin', 'nom', 'prenom', 'email', 'telephone', 'date_naissance', 'moyenne_generale', 'cv_path'])]
class Personne extends Model
{
    protected $table = 'personnes';

    public const MENTIONS = ['Très Bien', 'Bien', 'Assez Bien', 'Passable', 'Ajourné'];

    protected function casts(): array
    {
        return ['date_naissance' => 'date', 'moyenne_generale' => 'decimal:2'];
    }

    protected static function booted(): void
    {
        static::saving(function (Personne $personne): void {
            $grade = round((float) $personne->moyenne_generale, 2);
            $personne->moyenne_generale = $grade;
            $personne->mention = match (true) {
                $grade >= 16 => 'Très Bien',
                $grade >= 14 => 'Bien',
                $grade >= 12 => 'Assez Bien',
                $grade >= 10 => 'Passable',
                default => 'Ajourné',
            };
        });
    }
}
