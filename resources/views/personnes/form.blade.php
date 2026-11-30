@extends('layouts.app')

@section('title', $personne->exists ? 'Modifier un dossier' : 'Ajouter une personne')

@section('content')
<div class="page-header"><div><h1>{{ $personne->exists ? 'Modifier le dossier' : 'Ajouter une personne' }}</h1><p class="subtitle">Les informations sont validées côté serveur. Les CV PDF sont conservés dans un stockage privé.</p></div><a class="btn btn-secondary" href="{{ route('personnes.index') }}">← Retour à la liste</a></div>
<div class="form-card">
    <form method="post" action="{{ $personne->exists ? route('personnes.update', $personne) : route('personnes.store') }}" enctype="multipart/form-data">
        @csrf
        @if($personne->exists) @method('PUT') @endif
        <div class="form-grid">
            <div class="form-group"><label for="cin">Numéro CIN *</label><input id="cin" name="cin" value="{{ old('cin', $personne->cin) }}" placeholder="EE123456" @readonly($personne->exists) required>@if($personne->exists)<span class="field-hint">Le CIN ne peut pas être modifié.</span>@endif</div>
            <div class="form-group"><label for="date_naissance">Date de naissance *</label><input id="date_naissance" name="date_naissance" type="date" value="{{ old('date_naissance', $personne->date_naissance?->format('Y-m-d')) }}" required><span class="field-hint">Âge requis : 14 à 120 ans.</span></div>
            <div class="form-group"><label for="nom">Nom *</label><input id="nom" name="nom" value="{{ old('nom', $personne->nom) }}" required></div>
            <div class="form-group"><label for="prenom">Prénom *</label><input id="prenom" name="prenom" value="{{ old('prenom', $personne->prenom) }}" required></div>
            <div class="form-group"><label for="email">Adresse e-mail *</label><input id="email" name="email" type="email" value="{{ old('email', $personne->email) }}" required></div>
            <div class="form-group"><label for="telephone">Téléphone *</label><input id="telephone" name="telephone" type="tel" value="{{ old('telephone', $personne->telephone) }}" placeholder="0612345678" required></div>
            <div class="form-group"><label for="moyenne_generale">Moyenne générale /20 *</label><input id="moyenne_generale" name="moyenne_generale" type="number" step="0.01" min="0" max="20" value="{{ old('moyenne_generale', $personne->moyenne_generale ?? '12.00') }}" required><span class="field-hint">La mention est calculée automatiquement.</span></div>
            <div class="form-group"><label for="cv">CV (PDF, max. 3 Mo)</label><input id="cv" name="cv" type="file" accept=".pdf,application/pdf"><span class="field-hint">@if($personne->cv_path)CV actuel conservé si aucun nouveau fichier n’est choisi.@elseFacultatif.@endif</span></div>
            <div class="form-actions"><a class="btn btn-secondary" href="{{ route('personnes.index') }}">Annuler</a><button type="submit" class="btn">{{ $personne->exists ? 'Enregistrer les modifications' : 'Créer le dossier' }}</button></div>
        </div>
    </form>
</div>
@endsection
