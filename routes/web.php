<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CvController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DemoDataController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\PersonneController;
use App\Http\Controllers\PersonnesAiController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/personnes');

Route::middleware('guest')->group(function (): void {
    Route::get('/connexion', [AuthController::class, 'loginForm'])->name('login');
    Route::post('/connexion', [AuthController::class, 'login'])->middleware('throttle:5,1');
    Route::get('/inscription', [AuthController::class, 'registerForm'])->name('register');
    Route::post('/inscription', [AuthController::class, 'register'])->middleware('throttle:5,1');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/deconnexion', [AuthController::class, 'logout'])->name('logout');
    Route::get('/personnes', [PersonneController::class, 'index'])->name('personnes.index');
    Route::get('/personnes/creer', [PersonneController::class, 'create'])->name('personnes.create');
    Route::post('/personnes', [PersonneController::class, 'store'])->name('personnes.store');
    Route::prefix('personnes/assistant')->name('personnes.ai.')->group(function (): void {
        Route::get('/', [PersonnesAiController::class, 'index'])->name('index');
        Route::middleware('throttle:12,1')->group(function (): void {
            Route::post('/recherche', [PersonnesAiController::class, 'search'])->name('search');
            Route::post('/cin', [PersonnesAiController::class, 'card'])->name('card');
            Route::post('/commande', [PersonnesAiController::class, 'command'])->name('command');
            Route::post('/verification/{personne?}', [PersonnesAiController::class, 'review'])->name('review');
        });
    });
    Route::get('/personnes/{personne}/modifier', [PersonneController::class, 'edit'])->name('personnes.edit');
    Route::put('/personnes/{personne}', [PersonneController::class, 'update'])->name('personnes.update');
    Route::delete('/personnes/{personne}', [PersonneController::class, 'destroy'])->name('personnes.destroy');
    Route::get('/personnes/{personne}/cv', [CvController::class, 'show'])->name('personnes.cv');
    Route::get('/personnes/{personne}/cv/telecharger', [CvController::class, 'download'])->name('personnes.cv.download');
    Route::get('/personnes/{personne}', [PersonneController::class, 'show'])->name('personnes.show');
    Route::get('/statistiques', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/export', ExportController::class)->name('export');
    Route::post('/peupler', [DemoDataController::class, 'store'])->name('seed');
});
