@extends('layouts.app')

@section('title', 'Fiche de '.$personne->full_name)

@section('content')
<div class="page-header"><div><h1>Fiche — {{ $personne->full_name }}</h1><p class="subtitle">Dossier administratif et résultats académiques.</p></div><div class="header-actions"><a class="btn btn-secondary" href="{{ route('personnes.index') }}">← Annuaire</a><a class="btn" href="{{ route('personnes.edit', $personne) }}">Modifier</a></div></div>
<div class="profile-layout">
    <section class="profile-card">
        <div class="profile-banner"><div class="profile-avatar">{{ mb_strtoupper(mb_substr($personne->prenom, 0, 1).mb_substr($personne->nom, 0, 1)) }}</div><div><h2 class="profile-title">{{ $personne->full_name }}</h2><span class="badge-cin">CIN : {{ $personne->cin }}</span></div></div>
        <div class="details-grid">
            <div class="detail-item"><span class="detail-label">Nom</span><strong>{{ $personne->nom }}</strong></div>
            <div class="detail-item"><span class="detail-label">Prénom</span><strong>{{ $personne->prenom }}</strong></div>
            <div class="detail-item"><span class="detail-label">E-mail</span><a href="mailto:{{ $personne->email }}">{{ $personne->email }}</a></div>
            <div class="detail-item"><span class="detail-label">Téléphone</span><strong>{{ $personne->telephone }}</strong></div>
            <div class="detail-item"><span class="detail-label">Naissance</span><strong>{{ $personne->date_naissance->format('d/m/Y') }} ({{ $personne->age }} ans)</strong></div>
            <div class="detail-item"><span class="detail-label">Moyenne et mention</span><strong>{{ number_format((float) $personne->moyenne_generale, 2) }}/20 · {{ $personne->mention }}</strong></div>
            <div class="detail-item"><span class="detail-label">Créé le</span><strong>{{ $personne->created_at->format('d/m/Y H:i') }}</strong></div>
            <div class="detail-item"><span class="detail-label">Modifié le</span><strong>{{ $personne->updated_at->format('d/m/Y H:i') }}</strong></div>
        </div>
        <div class="profile-footer-actions"><form method="post" action="{{ route('personnes.destroy', $personne) }}" onsubmit="return confirm('Supprimer définitivement ce dossier ?')">@csrf @method('DELETE')<button class="btn btn-danger" type="submit">Supprimer ce dossier</button></form></div>
    </section>
    <section class="cv-preview-card">
        <div class="cv-preview-header"><h2>Curriculum Vitae (PDF)</h2>@if($personne->cv_path)<a class="btn btn-sm" href="{{ route('personnes.cv.download', $personne) }}">Télécharger</a>@endif</div>
        @if($personne->cv_path)<iframe class="cv-iframe" src="{{ route('personnes.cv', $personne) }}" title="Aperçu du CV de {{ $personne->full_name }}"></iframe>@else<div class="empty-state"><p>Aucun CV enregistré.</p><a class="btn btn-secondary btn-sm" href="{{ route('personnes.edit', $personne) }}">Ajouter un CV</a></div>@endif
    </section>
</div>
@endsection
