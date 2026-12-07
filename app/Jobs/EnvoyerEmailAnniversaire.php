<?php

namespace App\Jobs;

use App\Ai\PersonnesAi;
use App\Models\Personne;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Mail\Message;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class EnvoyerEmailAnniversaire implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 60;

    public int $uniqueFor = 86400;

    public function __construct(public int $personneId, public string $birthdayDate) {}

    public function uniqueId(): string
    {
        return "{$this->personneId}:{$this->birthdayDate}";
    }

    public function handle(PersonnesAi $ai): void
    {
        $birthday = Carbon::today('Africa/Casablanca');
        if (! config('personnes-ai.birthdays_enabled') || $birthday->toDateString() !== $this->birthdayDate) {
            return;
        }

        $personne = Personne::query()
            ->whereMonth('date_naissance', $birthday->month)
            ->whereDay('date_naissance', $birthday->day)
            ->find($this->personneId);
        if (! $personne || ! filter_var($personne->email, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        $delivery = DB::table('personne_birthday_emails')
            ->where('personne_id', $personne->id)
            ->where('birthday_date', $this->birthdayDate);
        if ($delivery->exists()) {
            return;
        }

        try {
            $body = $ai->birthdayMessage($personne->prenom, config('personnes-ai.birthday_language'));
        } catch (\Exception $exception) {
            logger()->warning('Génération du message d’anniversaire indisponible.', ['type' => $exception::class]);

            throw new \RuntimeException('Impossible de générer le message d’anniversaire.');
        }

        if ($body === '' || mb_strlen($body) > 1500) {
            throw new \RuntimeException('Le message d’anniversaire généré est invalide.');
        }

        $claimed = DB::table('personne_birthday_emails')->insertOrIgnore([
            'personne_id' => $personne->id,
            'birthday_date' => $this->birthdayDate,
            'attempted_at' => now(),
        ]);
        if (! $claimed) {
            return;
        }

        // Un transport peut avoir accepté le message avant de signaler une erreur.
        try {
            Mail::raw($body, fn (Message $message) => $message->to($personne->email)->subject('Joyeux anniversaire !'));
        } catch (\Exception $exception) {
            logger()->warning('Envoi d’anniversaire à vérifier.', ['personne_id' => $personne->id, 'type' => $exception::class]);

            return;
        }

        $delivery->update(['sent_at' => now()]);
    }
}
