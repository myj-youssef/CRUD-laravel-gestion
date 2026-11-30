<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PersonneRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $personne = $this->route('personne');

        return [
            'cin' => ['required', 'regex:/^[A-Z]{1,2}[0-9]{4,8}$/i', 'max:20', Rule::unique('personnes', 'cin')->ignore($personne)],
            'nom' => ['required', 'string', 'min:2', 'max:60', "regex:/^[\pL\s'-]+$/u"],
            'prenom' => ['required', 'string', 'min:2', 'max:60', "regex:/^[\pL\s'-]+$/u"],
            'email' => ['required', 'email', 'max:100', Rule::unique('personnes', 'email')->ignore($personne)],
            'telephone' => ['required', 'regex:/^(?:(?:\+|00)212|0)[5-7][0-9]{8}$|^\+?[0-9]{8,15}$/'],
            'date_naissance' => [
                'required',
                'date_format:Y-m-d',
                'before_or_equal:'.now()->subYears(14)->format('Y-m-d'),
                'after:'.now()->subYears(121)->format('Y-m-d'),
            ],
            'moyenne_generale' => ['required', 'numeric', 'min:0', 'max:20'],
            'cv' => ['nullable', 'file', 'mimes:pdf', 'max:3072'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'cin' => strtoupper(trim((string) $this->input('cin'))),
            'email' => strtolower(trim((string) $this->input('email'))),
            'moyenne_generale' => str_replace(',', '.', (string) $this->input('moyenne_generale')),
        ]);
    }

    public function messages(): array
    {
        return [
            'required' => 'Le champ :attribute est obligatoire.',
            'regex' => 'Le format du champ :attribute est invalide.',
            'min' => 'Le champ :attribute doit respecter la valeur minimale :min.',
            'max' => 'Le champ :attribute doit respecter la limite maximale :max.',
            'unique' => 'Cette valeur est déjà utilisée.',
            'email' => 'Veuillez saisir une adresse e-mail valide.',
            'date_format' => 'La date doit respecter le format AAAA-MM-JJ.',
            'before_or_equal' => 'La date de naissance doit correspondre à un âge minimum de 14 ans.',
            'after' => 'La date de naissance doit correspondre à un âge inférieur à 121 ans.',
            'numeric' => 'La moyenne doit être un nombre.',
            'mimes' => 'Le CV doit être un fichier PDF.',
            'file' => 'Le fichier transmis est invalide.',
        ];
    }

    public function attributes(): array
    {
        return [
            'cin' => 'CIN',
            'nom' => 'nom',
            'prenom' => 'prénom',
            'email' => 'adresse e-mail',
            'telephone' => 'téléphone',
            'date_naissance' => 'date de naissance',
            'moyenne_generale' => 'moyenne générale',
            'cv' => 'CV',
        ];
    }
}
