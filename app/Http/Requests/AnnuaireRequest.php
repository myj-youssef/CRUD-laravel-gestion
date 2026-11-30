<?php

namespace App\Http\Requests;

use App\Models\Personne;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AnnuaireRequest extends FormRequest
{
    public const SORTS = [
        'created_at' => 'Date d’ajout',
        'nom' => 'Nom',
        'cin' => 'CIN',
        'date_naissance' => 'Date de naissance',
        'moyenne_generale' => 'Moyenne',
        'id' => 'Identifiant',
    ];

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:150'],
            'mention' => ['nullable', Rule::in(Personne::MENTIONS)],
            'sort' => ['nullable', Rule::in(array_keys(self::SORTS))],
            'dir' => ['nullable', Rule::in(['asc', 'desc'])],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    protected function getRedirectUrl(): string
    {
        return route('personnes.index');
    }

    public function personnes(): Builder
    {
        $filters = $this->validated();
        $query = Personne::query();
        if (isset($filters['q'])) {
            $term = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $filters['q']);
            $query->where(function (Builder $match) use ($term): void {
                foreach (['cin', 'nom', 'prenom', 'email', 'telephone'] as $field) {
                    $match->orWhereRaw("LOWER({$field}) LIKE ? ESCAPE '!'", ['%'.mb_strtolower($term).'%']);
                }
            });
        }
        if (isset($filters['mention'])) {
            $query->where('mention', $filters['mention']);
        }

        return $query->orderBy($filters['sort'] ?? 'created_at', $filters['dir'] ?? 'desc')
            ->orderBy('cin');
    }
}
