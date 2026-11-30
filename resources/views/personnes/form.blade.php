@extends('layouts.app')

@section('title', $personne->exists ? 'Modifier un dossier' : 'Ajouter une personne')

@section('content')
<div class="page-header record-header">
    <div>
        <h1>{{ $personne->exists ? 'Modifier le dossier' : 'Ajouter une personne' }}</h1>
        <p class="subtitle">Les champs marqués d’un astérisque sont obligatoires.</p>
    </div>
    <a class="btn btn-secondary" href="{{ route('personnes.index') }}">← Retour à l’annuaire</a>
</div>
<div class="form-card">
    <form class="record-form" method="post" action="{{ $personne->exists ? route('personnes.update', $personne) : route('personnes.store') }}" enctype="multipart/form-data">
        @csrf
        @if($personne->exists) @method('PUT') @endif
        <section class="form-section" aria-labelledby="identity-heading">
            <h2 id="identity-heading">Identité</h2>
            <div class="form-grid">
                <div class="form-group">
                    <label for="prenom">Prénom *</label>
                    <input id="prenom" name="prenom" type="text" value="{{ old('prenom', $personne->prenom) }}" required>
                </div>
                <div class="form-group">
                    <label for="nom">Nom *</label>
                    <input id="nom" name="nom" type="text" value="{{ old('nom', $personne->nom) }}" required>
                </div>
                <div class="form-group">
                    <label for="cin">Numéro CIN *</label>
                    <input id="cin" name="cin" type="text" value="{{ old('cin', $personne->cin) }}" placeholder="EE123456" @readonly($personne->exists) @if($personne->exists) aria-describedby="cin-hint" @endif required>
                    @if($personne->exists)
                        <span class="field-hint" id="cin-hint">Le CIN ne peut pas être modifié.</span>
                    @endif
                </div>
                <div class="form-group">
                    <label for="date_naissance">Date de naissance *</label>
                    <input id="date_naissance" name="date_naissance" type="date" value="{{ old('date_naissance', $personne->date_naissance?->format('Y-m-d')) }}" aria-describedby="birth-hint" required>
                    <span class="field-hint" id="birth-hint">Âge requis de 14 à 120 ans.</span>
                </div>
            </div>
        </section>
        <section class="form-section" aria-labelledby="contact-heading">
            <h2 id="contact-heading">Coordonnées</h2>
            <div class="form-grid">
                <div class="form-group">
                    <label for="email">Adresse e-mail *</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $personne->email) }}" required>
                </div>
                <div class="form-group">
                    <label for="telephone">Téléphone *</label>
                    <input id="telephone" name="telephone" type="tel" value="{{ old('telephone', $personne->telephone) }}" placeholder="0612345678" required>
                </div>
            </div>
        </section>
        <section class="form-section" aria-labelledby="record-heading">
            <h2 id="record-heading">Résultats et CV</h2>
            <div class="form-grid">
                <div class="form-group">
                    <label for="moyenne_generale">Moyenne générale sur 20 *</label>
                    <input id="moyenne_generale" name="moyenne_generale" type="number" step="0.01" min="0" max="20" value="{{ old('moyenne_generale', $personne->moyenne_generale ?? '12.00') }}" aria-describedby="grade-hint" required>
                    <span class="field-hint" id="grade-hint">La mention est calculée automatiquement.</span>
                </div>
                <div class="form-group">
                    <label for="cv">CV facultatif (PDF, 3 Mo max.)</label>
                    <input id="cv" name="cv" type="file" accept=".pdf,application/pdf" @if($personne->cv_path) aria-describedby="cv-hint" @endif>
                    @if($personne->cv_path)
                        <span class="field-hint" id="cv-hint">Le CV actuel est conservé si aucun fichier n’est choisi.</span>
                    @endif
                </div>
            </div>
        </section>
        <div class="form-actions">
            <a class="btn btn-secondary" href="{{ route('personnes.index') }}">Annuler</a>
            <button type="submit" class="btn">{{ $personne->exists ? 'Enregistrer les modifications' : 'Créer le dossier' }}</button>
        </div>
    </form>
</div>
@endsection
