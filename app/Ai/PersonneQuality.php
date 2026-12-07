<?php

namespace App\Ai;

use App\Models\Personne;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class PersonneQuality
{
    public function __construct(private PersonnesAi $ai) {}

    public function review(array $profile, ?int $personneId = null): array
    {
        $warnings = [];
        if (isset($profile['cin']) && ! preg_match('/^[A-Z]{1,2}[0-9]{4,8}$/i', $profile['cin'])) {
            $warnings[] = 'Le format du CIN doit être vérifié.';
        }

        $birthday = null;
        if (isset($profile['date_naissance'])) {
            $date = $profile['date_naissance'];
            if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts)
                && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
                $birthday = Carbon::parse($date);
            }
            if (! $birthday || $birthday->gt(today()->subYears(14)) || $birthday->lte(today()->subYears(121))) {
                $warnings[] = 'La date de naissance doit correspondre à un âge de 14 à 120 ans.';
            }
        }

        return array_values(array_unique([
            ...$warnings,
            ...$this->ai->review($profile, $this->candidates($profile, $personneId, $birthday)),
        ]));
    }

    public static function profile(Personne $personne): array
    {
        return [
            'cin' => $personne->cin,
            'nom' => $personne->nom,
            'prenom' => $personne->prenom,
            'email' => $personne->email,
            'date_naissance' => $personne->date_naissance?->format('Y-m-d'),
        ];
    }

    private function candidates(array $profile, ?int $personneId, ?Carbon $birthday): array
    {
        $prefixes = [];
        foreach (['nom', 'prenom', 'email'] as $field) {
            $value = str_replace(['%', '_', '\\'], '', trim($profile[$field] ?? ''));
            if (mb_strlen($value) >= 2) {
                $prefixes[$field] = mb_substr($value, 0, $field === 'email' ? 5 : 2).'%';
            }
        }

        if (! $prefixes && ! $birthday) {
            return [];
        }

        return Personne::query()
            ->when($personneId, fn (Builder $query) => $query->whereKeyNot($personneId))
            ->where(function (Builder $query) use ($prefixes, $birthday): void {
                foreach ($prefixes as $field => $prefix) {
                    $query->orWhereLike($field, $prefix);
                }
                if ($birthday) {
                    $query->orWhereBetween('date_naissance', [
                        $birthday->copy()->subDays(10)->toDateString(),
                        $birthday->copy()->addDays(10)->toDateString(),
                    ]);
                }
            })
            ->when(isset($profile['email']), fn (Builder $query) => $query->orderByRaw(
                'CASE WHEN email = ? THEN 0 ELSE 1 END', [strtolower($profile['email'])],
            ))
            ->when($birthday, fn (Builder $query) => $query->orderByRaw(
                'CASE WHEN date_naissance = ? THEN 0 ELSE 1 END', [$birthday->toDateString()],
            ))
            ->latest('id')
            ->limit(12)
            ->get(['id', 'nom', 'prenom', 'email', 'date_naissance'])
            ->map(fn (Personne $personne) => ['id' => $personne->id, ...collect(self::profile($personne))->except('cin')->all()])
            ->all();
    }
}
