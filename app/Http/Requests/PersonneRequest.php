<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PersonneRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $normalized = [];
        foreach (['cin', 'email', 'telephone', 'moyenne_generale'] as $field) {
            $value = $this->input($field);
            if (! is_string($value)) {
                continue;
            }
            $normalized[$field] = match ($field) {
                'cin' => strtoupper(trim($value)),
                'email' => strtolower(trim($value)),
                'moyenne_generale' => str_replace(',', '.', trim($value)),
                default => trim($value),
            };
        }
        $this->merge($normalized);
    }

    public function rules(): array
    {
        $personne = $this->route('personne');
        $email = Rule::unique('personnes', 'email');
        if ($personne) {
            $email->ignore($personne);
        }

        return [
            'cin' => $personne
                ? ['prohibited']
                : ['required', 'string', 'regex:/\A[A-Z]{1,2}[0-9]{4,8}\z/', Rule::unique('personnes', 'cin')],
            'nom' => ['required', 'string', 'min:2', 'max:50', "regex:/\A[\p{L}\p{M} '\x{2019}-]+\z/u"],
            'prenom' => ['required', 'string', 'min:2', 'max:50', "regex:/\A[\p{L}\p{M} '\x{2019}-]+\z/u"],
            'email' => ['required', 'string', 'email:rfc', 'max:100', $email],
            'telephone' => ['bail', 'required', 'string', 'max:30', function ($attribute, $value, $fail): void {
                $digits = preg_replace('/[\s.-]/', '', $value);
                if (! preg_match('/\A(?:(?:\+|00)212|0)[5-7][0-9]{8}\z/', $digits)
                    && ! preg_match('/\A\+?[0-9]{8,15}\z/', $digits)) {
                    $fail('Saisissez un numéro de téléphone valide.');
                }
            }],
            'date_naissance' => ['bail', 'required', 'date_format:Y-m-d', function ($attribute, $value, $fail): void {
                $birth = \Illuminate\Support\Carbon::createFromFormat('!Y-m-d', $value);
                $today = today();
                $age = $birth->diff($today)->y;
                if ($birth->greaterThan($today) || $age < 14 || $age > 120) {
                    $fail('La personne doit avoir entre 14 et 120 ans.');
                }
            }],
            'moyenne_generale' => ['required', 'numeric', 'between:0,20'],
            'cv' => ['nullable', 'file', 'mimes:pdf', 'extensions:pdf', 'min:0.001', 'max:3072'],
        ];
    }

    public function messages(): array
    {
        return [
            'cin.prohibited' => 'Le CIN ne peut pas être modifié.',
            'cin.required' => 'Le CIN est obligatoire.',
            'cin.regex' => 'Saisissez 1 à 2 lettres suivies de 4 à 8 chiffres.',
            'cin.unique' => 'Ce CIN est déjà enregistré.',
            'nom.required' => 'Le nom est obligatoire.',
            'prenom.required' => 'Le prénom est obligatoire.',
            'nom.*' => 'Le nom doit contenir 2 à 50 caractères.',
            'prenom.*' => 'Le prénom doit contenir 2 à 50 caractères.',
            'email.unique' => 'Cette adresse e-mail est déjà utilisée.',
            'email.*' => 'Saisissez une adresse e-mail valide.',
            'telephone.*' => 'Saisissez un numéro de téléphone valide.',
            'date_naissance.*' => 'Saisissez une date de naissance valide.',
            'moyenne_generale.*' => 'Saisissez une moyenne comprise entre 0 et 20.',
            'cv.*' => 'Joignez un PDF valide de 3 Mio maximum.',
        ];
    }
}
