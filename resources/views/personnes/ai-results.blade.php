@extends('layouts.app')

@section('title', 'Résultats de recherche')

@section('content')
<div class="page-header">
    <div>
        <h1>Résultats de recherche</h1>
        <p class="subtitle">Jusqu’à 25 dossiers correspondant aux critères.</p>
    </div>
    <a class="btn btn-secondary" href="{{ route('personnes.ai.index') }}">Nouvelle recherche</a>
</div>

<div class="directory">
    @if($people->isEmpty())
        <p class="empty-state">Aucun dossier trouvé.</p>
    @else
        <div class="table-responsive ai-results-table">
            <table>
                <thead>
                    <tr><th>Nom complet</th><th>CIN</th><th>Naissance</th><th>Mention</th></tr>
                </thead>
                <tbody>
                    @foreach($people as $personne)
                        <tr>
                            <td><a href="{{ route('personnes.show', $personne) }}">{{ $personne->full_name }}</a></td>
                            <td>{{ $personne->cin }}</td>
                            <td>{{ $personne->date_naissance->format('d/m/Y') }}</td>
                            <td>{{ $personne->mention }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
