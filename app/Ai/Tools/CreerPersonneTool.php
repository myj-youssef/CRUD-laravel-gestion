<?php

namespace App\Ai\Tools;

use App\Models\Personne;

class CreerPersonneTool
{
    // Appelé par le contrôleur après la soumission du formulaire et sa validation.
    public function handle(array $validated): Personne
    {
        return Personne::create($validated);
    }
}
