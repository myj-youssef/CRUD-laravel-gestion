<?php

use App\Models\User;
use App\Services\CvStorage;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

Artisan::command('operateur:creer {email} {--nom=Opérateur}', function (): int {
    $email = Str::lower(trim($this->argument('email')));
    $name = trim($this->option('nom'));
    $password = $this->secret('Mot de passe (12 caractères minimum)');
    $validator = Validator::make(compact('email', 'name', 'password'), [
        'name' => ['required', 'string', 'max:255'],
        'email' => ['required', 'email', 'max:255', 'unique:users,email'],
        'password' => ['required', 'string', Password::min(12), 'max:72'],
    ]);
    if ($validator->fails()) {
        $this->error($validator->errors()->first());

        return 1;
    }
    User::create($validator->validated());
    $this->info('Opérateur créé.');

    return 0;
})->purpose('Créer un compte opérateur');

Artisan::command('cv:nettoyer', function (CvStorage $storage): int {
    $pending = DB::table('pending_cv_deletions')->lazyById(100, 'path');
    foreach ($pending as $entry) {
        $storage->deletePending($entry->path);
    }

    return DB::table('pending_cv_deletions')->exists() ? 1 : 0;
})->purpose('Réessayer les suppressions de CV en attente');

Schedule::command('cv:nettoyer')->hourly()->withoutOverlapping();
