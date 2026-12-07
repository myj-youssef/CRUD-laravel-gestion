<?php

use App\Jobs\AuditerPersonnes;
use App\Jobs\EnvoyerEmailAnniversaire;
use App\Models\Personne;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('personnes:auditer', function (): void {
    if (! config('personnes-ai.audit_enabled')) {
        $this->warn('L’analyse IA planifiée est désactivée.');

        return;
    }

    AuditerPersonnes::dispatch();
})->purpose('Analyser les dossiers nouveaux ou modifiés et signaler les doublons possibles.');

Artisan::command('personnes:anniversaires', function (): void {
    if (! config('personnes-ai.birthdays_enabled')) {
        $this->warn('Les e-mails d’anniversaire sont désactivés.');

        return;
    }

    $birthday = Carbon::today('Africa/Casablanca');
    Personne::query()
        ->whereMonth('date_naissance', $birthday->month)
        ->whereDay('date_naissance', $birthday->day)
        ->select('id')
        ->eachById(fn (Personne $personne) => EnvoyerEmailAnniversaire::dispatch($personne->id, $birthday->toDateString()));
})->purpose('Préparer les e-mails d’anniversaire des personnes nées à la date du jour.');

Schedule::command('personnes:auditer')->everyMinute()->withoutOverlapping()
    ->when(fn () => config('personnes-ai.audit_enabled'));
Schedule::command('personnes:anniversaires')->dailyAt('08:00')->timezone('Africa/Casablanca')->withoutOverlapping()
    ->when(fn () => config('personnes-ai.birthdays_enabled'));
