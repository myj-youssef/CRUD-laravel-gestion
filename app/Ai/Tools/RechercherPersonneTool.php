<?php

namespace App\Ai\Tools;

use App\Models\Personne;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RechercherPersonneTool
{
    public function handle(array $filters): Collection
    {
        $filters = array_filter($filters, fn ($value) => $value !== null && $value !== '');
        $validator = Validator::make($filters, [
            'nom' => ['string', 'max:60', "regex:/^[\pL][\pL\pM\s’'-]*$/u"],
            'prenom' => ['string', 'max:60', "regex:/^[\pL][\pL\pM\s’'-]*$/u"],
            'nom_ou_prenom' => ['string', 'max:60', "regex:/^[\pL][\pL\pM\s’'-]*$/u"],
            'cin' => ['string', 'max:20'],
            'email' => ['email', 'max:100'],
            'telephone' => ['string', 'max:30'],
            'mention' => [Rule::in(Personne::MENTIONS)],
            'naissance_debut' => ['date_format:Y-m-d'],
            'naissance_fin' => ['date_format:Y-m-d'],
            'age_min' => ['integer', 'between:0,120'],
            'age_max' => ['integer', 'between:0,120'],
            'moyenne_min' => ['numeric', 'between:0,20'],
            'moyenne_max' => ['numeric', 'between:0,20'],
        ]);

        if (($filters['comprise'] ?? false) !== true || $validator->fails() || ! $validator->validated()) {
            throw ValidationException::withMessages(['question' => 'Précisez un nom, un CIN ou un critère comme une année de naissance.']);
        }

        $query = Personne::query();
        foreach ($validator->validated() as $field => $value) {
            match ($field) {
                'nom', 'prenom' => $query->whereLike($field, '%'.trim($value).'%'),
                'nom_ou_prenom' => $query->where(fn (Builder $names) => $names
                    ->whereLike('nom', '%'.trim($value).'%')
                    ->orWhereLike('prenom', '%'.trim($value).'%')),
                'cin' => $query->where('cin', strtoupper($value)),
                'email' => $query->where('email', strtolower($value)),
                'telephone', 'mention' => $query->where($field, $value),
                'naissance_debut' => $query->whereDate('date_naissance', '>=', $value),
                'naissance_fin' => $query->whereDate('date_naissance', '<=', $value),
                'age_min' => $query->whereDate('date_naissance', '<=', today()->subYearsNoOverflow((int) $value)),
                'age_max' => $query->whereDate('date_naissance', '>', today()->subYearsNoOverflow((int) $value + 1)),
                'moyenne_min' => $query->where('moyenne_generale', '>=', $value),
                'moyenne_max' => $query->where('moyenne_generale', '<=', $value),
            };
        }

        return $query->orderBy('nom')->orderBy('prenom')->orderBy('id')->limit(25)->get();
    }
}
