@extends('layout')
@section('title', $personne->exists ? 'Modifier le dossier' : 'Nouveau dossier')
@section('content')
    @php
        $formValue = static function (string $field, mixed $fallback = null): mixed {
            $value = old($field, $fallback);
            return is_scalar($value) ? $value : $fallback;
        };
    @endphp
    <a class="back" href="{{ $personne->exists ? route('personnes.show', $personne) : route('personnes.index') }}">← Retour</a>
    <h1>{{ $personne->exists ? 'Modifier le dossier' : 'Nouveau dossier' }}</h1>

    <form class="panel stack" method="post" action="{{ $personne->exists ? route('personnes.update', $personne) : route('personnes.store') }}" enctype="multipart/form-data">
        @csrf
        @if($personne->exists) @method('PATCH') @endif
        <div class="form-grid">
            <div>
                @if($personne->exists)
                    <label>CIN <input value="{{ $personne->cin }}" readonly></label>
                @else
                    <label>CIN <input name="cin" value="{{ $formValue('cin') }}" maxlength="10" required></label>
                @endif
                @error('cin') <p class="error" role="alert">{{ $message }}</p> @enderror
            </div>
            @foreach(['nom' => 'Nom', 'prenom' => 'Prénom'] as $field => $label)
                <div>
                    <label>{{ $label }}
                        <input name="{{ $field }}" value="{{ $formValue($field, $personne->$field) }}" minlength="2" maxlength="50" required>
                    </label>
                    @error($field) <p class="error" role="alert">{{ $message }}</p> @enderror
                </div>
            @endforeach
            <div>
                <label>E-mail
                    <input type="email" name="email" value="{{ $formValue('email', $personne->email) }}" maxlength="100" required>
                </label>
                @error('email') <p class="error" role="alert">{{ $message }}</p> @enderror
            </div>
            <div>
                <label>Téléphone
                    <input type="tel" name="telephone" value="{{ $formValue('telephone', $personne->telephone) }}" maxlength="30" required>
                </label>
                @error('telephone') <p class="error" role="alert">{{ $message }}</p> @enderror
            </div>
            <div>
                <label>Date de naissance
                    <input type="date" name="date_naissance" value="{{ $formValue('date_naissance', $personne->date_naissance?->format('Y-m-d')) }}" required>
                </label>
                @error('date_naissance') <p class="error" role="alert">{{ $message }}</p> @enderror
            </div>
            <div>
                <label>Moyenne générale (/20)
                    <input type="number" name="moyenne_generale" value="{{ $formValue('moyenne_generale', $personne->moyenne_generale) }}" min="0" max="20" step="0.01" required>
                </label>
                @error('moyenne_generale') <p class="error" role="alert">{{ $message }}</p> @enderror
            </div>
            <div>
                <label>CV facultatif (PDF, 3 Mio maximum)
                    <input type="file" name="cv" accept=".pdf,application/pdf">
                </label>
                @if($hasCv ?? false)
                    <a href="{{ route('personnes.cv', $personne) }}">Afficher le CV actuel</a>
                @endif
                @error('cv') <p class="error" role="alert">{{ $message }}</p> @enderror
            </div>
        </div>
        <div class="actions">
            <button class="button primary">Enregistrer</button>
            <a class="button" href="{{ $personne->exists ? route('personnes.show', $personne) : route('personnes.index') }}">Annuler</a>
        </div>
    </form>
@endsection
