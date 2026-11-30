<?php

namespace App\Http\Controllers;

use App\Models\Personne;
use Illuminate\Http\Request;

class DemoDataController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nombre' => ['required', 'integer', 'min:1', 'max:100'],
        ]);

        Personne::factory()->count($validated['nombre'])->create();

        return redirect()->route('personnes.index')->with('success', $validated['nombre'].' dossiers de démonstration créés.');
    }
}
