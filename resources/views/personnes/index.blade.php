@extends('layout')
@section('title', 'Annuaire')
@section('content')
    <div class="page-heading">
        <div><h1>Annuaire des personnes</h1><p class="muted">Recherchez et gérez les dossiers individuels.</p></div>
        <div class="actions">
            <a class="button" href="{{ route('personnes.export', \Illuminate\Support\Arr::except($filters, 'page')) }}">Exporter en CSV</a>
            <a class="button primary" href="{{ route('personnes.create') }}">Nouveau dossier</a>
        </div>
    </div>

    <dl class="metrics" aria-label="Indicateurs de l’ensemble de l’annuaire">
        <div><dt>Dossiers au total</dt><dd>{{ $stats['total'] }}</dd></div>
        <div>
            <dt>Moyenne globale</dt>
            <dd>{{ $stats['moyenne'] === null ? '—' : number_format($stats['moyenne'], 2, ',', ' ') . ' / 20' }}</dd>
            @if($stats['min'] !== null)
                <small>Min. {{ number_format($stats['min'], 2, ',', ' ') }} · Max. {{ number_format($stats['max'], 2, ',', ' ') }}</small>
            @endif
        </div>
        <div><dt>Réussite (≥ 10)</dt><dd>{{ $stats['taux'] === null ? '—' : number_format($stats['taux'], 1, ',', ' ') . ' %' }}</dd></div>
        <div><dt>Dossiers avec CV</dt><dd>{{ $stats['cv'] }}</dd></div>
    </dl>

    <section class="panel">
        @if($errors->any())
            <p class="error" role="alert">Vérifiez les paramètres de recherche, de tri ou de pagination.</p>
        @endif
        <form method="get" action="{{ route('personnes.index') }}" class="filters" role="search">
            <label>Recherche
                <input name="q" type="search" value="{{ $filters['q'] ?? '' }}" maxlength="150" placeholder="Nom, CIN, e-mail, téléphone…">
            </label>
            <label>Mention
                <select name="mention"><option value="">Toutes</option>
                    @foreach(\App\Models\Personne::MENTIONS as $mention)
                        <option @selected(($filters['mention'] ?? '') === $mention)>{{ $mention }}</option>
                    @endforeach
                </select>
            </label>
            <label>Tri
                <select name="sort">
                    @foreach($sorts as $key => $label)
                        <option value="{{ $key }}" @selected(($filters['sort'] ?? 'created_at') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label>Ordre
                <select name="dir">
                    <option value="desc" @selected(($filters['dir'] ?? 'desc') === 'desc')>Décroissant</option>
                    <option value="asc" @selected(($filters['dir'] ?? 'desc') === 'asc')>Croissant</option>
                </select>
            </label>
            <div class="actions">
                <button class="button primary">Appliquer</button>
                <a class="button" href="{{ route('personnes.index') }}">Réinitialiser</a>
            </div>
        </form>

        @if($personnes->isEmpty())
            <p class="empty">Aucun dossier sur cette page.</p>
        @else
            <div class="table-scroll" tabindex="0" role="region" aria-label="Dossiers">
                <table>
                    <thead><tr><th scope="col">Personne</th><th scope="col">CIN</th><th scope="col">Téléphone</th><th scope="col">Moyenne</th><th scope="col">Mention</th><th scope="col">CV</th><th scope="col">Actions</th></tr></thead>
                    <tbody>
                        @foreach($personnes as $personne)
                            <tr>
                                <td><a href="{{ route('personnes.show', $personne) }}">{{ $personne->prenom }} {{ $personne->nom }}</a><small>{{ $personne->email }}</small></td>
                                <td>{{ $personne->cin }}</td>
                                <td>{{ $personne->telephone }}</td>
                                <td>{{ number_format((float) $personne->moyenne_generale, 2, ',', ' ') }}</td>
                                <td><span class="tag">{{ $personne->mention }}</span></td>
                                <td>
                                    @if($personne->cv_path)
                                        <a href="{{ route('personnes.cv', $personne) }}" aria-label="CV de {{ $personne->prenom }} {{ $personne->nom }}">PDF</a>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td><a href="{{ route('personnes.edit', $personne) }}">Modifier</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <div class="pagination" aria-label="Pagination">
            <span>{{ $personnes->total() }} dossier(s) · Page {{ $personnes->currentPage() }} sur {{ $personnes->lastPage() }}</span>
            <div class="actions">
                @if($personnes->previousPageUrl())
                    <a class="button" href="{{ $personnes->previousPageUrl() }}">Précédente</a>
                @endif
                @if($personnes->nextPageUrl())
                    <a class="button" href="{{ $personnes->nextPageUrl() }}">Suivante</a>
                @endif
            </div>
        </div>
    </section>
@endsection
