<?php

use App\Http\Controllers\ConnexionController;
use App\Http\Controllers\PersonneController;
use App\Http\Controllers\StatistiquesController;
use Illuminate\Support\Facades\Route;

Route::pattern('personne', '[0-9]+');

Route::middleware('guest')->group(function (): void {
    Route::get('/connexion', [ConnexionController::class, 'create'])->name('login');
    Route::post('/connexion', [ConnexionController::class, 'store'])->middleware('throttle:8,1');
});

Route::middleware('auth')->group(function (): void {
    Route::redirect('/', '/personnes');
    Route::post('/deconnexion', [ConnexionController::class, 'destroy'])->name('logout');
    Route::get('/statistiques', StatistiquesController::class)->name('statistiques');
    Route::get('/personnes/export', [PersonneController::class, 'export'])->name('personnes.export');
    Route::get('/personnes/{personne}/cv', [PersonneController::class, 'cv'])
        ->whereNumber('personne')->name('personnes.cv');
    Route::resource('personnes', PersonneController::class)
        ->parameters(['personnes' => 'personne']);
});
