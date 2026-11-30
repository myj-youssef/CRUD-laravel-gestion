@extends('layouts.app')

@section('title', 'Annuaire des personnes')

@section('content')
<div class="page-header">
    <div><h1>Annuaire des dossiers</h1><p class="subtitle">Gérez les coordonnées, résultats académiques et CV PDF des personnes.</p></div>
    <div class="header-actions">
        <a class="btn" href="{{ route('personnes.create') }}">Ajouter une personne</a>
        <form method="post" action="{{ route('seed') }}" onsubmit="return confirm('Générer des dossiers de démonstration ?')">
            @csrf
            <input type="hidden" name="nombre" value="15">
            <button type="submit" class="btn btn-secondary">Générer 15 dossiers fictifs</button>
        </form>
    </div>
</div>

@php($passCount = (int) ($mentions['Ajourné'] ?? 0))
<div class="kpi-grid">
    <div class="kpi-card"><span class="kpi-label">Dossiers enregistrés</span><strong class="kpi-value">{{ $summary->total }}</strong></div>
    <div class="kpi-card"><span class="kpi-label">Moyenne générale</span><strong class="kpi-value">{{ number_format((float) $summary->average, 2) }} <small>/20</small></strong><span class="kpi-meta">Min {{ number_format((float) $summary->lowest, 2) }} · Max {{ number_format((float) $summary->highest, 2) }}</span></div>
    <div class="kpi-card"><span class="kpi-label">Taux de réussite (≥ 10)</span><strong class="kpi-value">{{ $summary->total ? number_format((($summary->total - $passCount) / $summary->total) * 100, 1) : '0.0' }}%</strong></div>
    <div class="kpi-card"><span class="kpi-label">CV enregistrés</span><strong class="kpi-value">{{ $summary->with_cv ?? 0 }}</strong><span class="kpi-meta">Fichiers en stockage privé</span></div>
</div>

<section class="directory" aria-labelledby="directory-heading">
<div class="table-toolbar">
    <div class="table-heading">
        <h2 id="directory-heading">Liste des dossiers</h2>
        <span class="toolbar-summary">{{ $people->total() }} résultat(s)</span>
    </div>
    <form method="get" action="{{ route('personnes.index') }}" class="search-form" role="search">
        <label class="search-field">
            Recherche
            <input type="search" name="q" value="{{ $search }}" placeholder="CIN, nom, e-mail, téléphone…">
        </label>
        <label>
            Mention
            <select name="mention">
                <option value="">Toutes les mentions</option>
                @foreach (\App\Models\Personne::MENTIONS as $option)
                    <option value="{{ $option }}" @selected($mention === $option)>{{ $option }}</option>
                @endforeach
            </select>
        </label>
        <label>
            Trier par
            <select name="sort">
                <option value="date_creation" @selected($sort === 'date_creation')>Date de création</option>
                <option value="nom" @selected($sort === 'nom')>Nom</option>
                <option value="moyenne_generale" @selected($sort === 'moyenne_generale')>Moyenne</option>
                <option value="date_naissance" @selected($sort === 'date_naissance')>Naissance</option>
                <option value="cin" @selected($sort === 'cin')>CIN</option>
            </select>
        </label>
        <label>
            Ordre
            <select name="dir">
                <option value="desc" @selected($direction === 'desc')>Décroissant</option>
                <option value="asc" @selected($direction === 'asc')>Croissant</option>
            </select>
        </label>
        <div class="filter-actions">
            <button class="btn" type="submit">Filtrer</button>
            @if($search !== '' || $mention !== '' || $sort !== 'date_creation' || $direction !== 'desc')
                <a href="{{ route('personnes.index') }}" class="btn btn-secondary">Réinitialiser</a>
            @endif
        </div>
    </form>
    @if($people->isNotEmpty())
        <p class="table-scroll-hint">Faites défiler le tableau pour voir toutes les colonnes.</p>
    @endif
</div>

<div class="table-responsive" role="region" aria-labelledby="directory-heading" tabindex="0">
<table>
    <thead><tr><th scope="col" class="portrait-column">Photo de profil</th><th scope="col">CIN</th><th scope="col">Nom complet</th><th scope="col">Contact</th><th scope="col">Naissance / âge</th><th scope="col">Moyenne / mention</th><th scope="col">CV</th><th scope="col">Actions</th></tr></thead>
    <tbody>
    @forelse ($people as $personne)
        <tr>
            <td class="portrait-column"><x-personne-avatar :personne="$personne" /></td>
            <td><span class="badge-cin">{{ $personne->cin }}</span></td>
            <td><a class="user-name-link" href="{{ route('personnes.show', $personne) }}">{{ $personne->full_name }}</a></td>
            <td><div class="contact-cell"><a class="email-link" href="mailto:{{ $personne->email }}">{{ $personne->email }}</a><span class="phone-sub">{{ $personne->telephone }}</span></div></td>
            <td><div class="date-cell"><span>{{ $personne->date_naissance->format('d/m/Y') }}</span><span class="age-pill">{{ $personne->age }} ans</span></div></td>
            <td><div class="grade-cell"><strong>{{ number_format((float) $personne->moyenne_generale, 2) }}/20</strong><span class="badge badge-mention-{{ match($personne->mention) {'Très Bien'=>'tb','Bien'=>'b','Assez Bien'=>'ab','Passable'=>'p',default=>'aj'} }}">{{ $personne->mention }}</span></div></td>
            <td>@if($personne->cv_path)<a class="badge badge-pdf" href="{{ route('personnes.cv', $personne) }}" target="_blank" rel="noopener">Voir CV</a>@else<span class="badge badge-none">Non fourni</span>@endif</td>
            <td><div class="action-links"><a class="action-view" href="{{ route('personnes.show', $personne) }}">Fiche</a><a class="action-edit" href="{{ route('personnes.edit', $personne) }}">Modifier</a><form method="post" action="{{ route('personnes.destroy', $personne) }}" onsubmit="return confirm('Supprimer ce dossier ?')">@csrf @method('DELETE')<button class="action-delete" type="submit">Supprimer</button></form></div></td>
        </tr>
    @empty
        <tr><td colspan="8"><div class="empty-state"><h2>Aucun dossier trouvé</h2><p>Ajoutez une personne ou modifiez vos filtres.</p></div></td></tr>
    @endforelse
    </tbody>
</table>
</div>
<nav class="pagination" aria-label="Pagination">
    <span>{{ $people->firstItem() ?? 0 }}–{{ $people->lastItem() ?? 0 }} sur {{ $people->total() }}</span>
    <div class="page-numbers">
        @if($people->onFirstPage())<span class="page-link disabled">Précédent</span>@else<a class="page-link" href="{{ $people->previousPageUrl() }}">Précédent</a>@endif
        <span class="page-link active" aria-current="page">{{ $people->currentPage() }} / {{ $people->lastPage() }}</span>
        @if($people->hasMorePages())<a class="page-link" href="{{ $people->nextPageUrl() }}">Suivant</a>@else<span class="page-link disabled">Suivant</span>@endif
    </div>
</nav>
</section>
@endsection
