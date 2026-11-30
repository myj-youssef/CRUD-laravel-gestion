<?php

namespace App\Http\Controllers;

use App\Models\Personne;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CvController extends Controller
{
    public function show(Personne $personne): BinaryFileResponse
    {
        abort_unless($personne->cv_path && Storage::disk('local')->exists($personne->cv_path), 404);

        return response()->file(Storage::disk('local')->path($personne->cv_path), [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function download(Personne $personne): BinaryFileResponse
    {
        abort_unless($personne->cv_path && Storage::disk('local')->exists($personne->cv_path), 404);

        return response()->download(Storage::disk('local')->path($personne->cv_path), 'cv-'.$personne->cin.'.pdf', [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
