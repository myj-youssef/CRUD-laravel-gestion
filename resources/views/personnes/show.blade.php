@extends('layout')
@section('title', $personne->prenom.' '.$personne->nom)
@section('content')
    <a class="back" href="{{ route('personnes.index') }}">← Annuaire</a>
    <div class="page-heading">
        <div>
            <h1>{{ $personne->prenom }} {{ $personne->nom }}</h1>
            <p class="muted">CIN {{ $personne->cin }}</p>
        </div>
        <a class="button primary" href="{{ route('personnes.edit', $personne) }}">Modifier le dossier</a>
    </div>
    <section class="panel">
        <h2>Informations du dossier</h2>
        <dl class="detail">
            <div><dt>E-mail</dt><dd><a href="mailto:{{ $personne->email }}">{{ $personne->email }}</a></dd></div>
            <div><dt>Téléphone</dt><dd>{{ $personne->telephone }}</dd></div>
            <div><dt>Date de naissance</dt><dd>{{ $personne->date_naissance->format('d/m/Y') }} · {{ $personne->date_naissance->age }} ans</dd></div>
            <div><dt>Moyenne générale</dt><dd>{{ number_format((float) $personne->moyenne_generale, 2, ',', ' ') }} / 20</dd></div>
            <div><dt>Mention</dt><dd><span class="tag">{{ $personne->mention }}</span></dd></div>
        </dl>
        <details>
            <summary>Supprimer ce dossier</summary>
            <form method="post" action="{{ route('personnes.destroy', $personne) }}">
                @csrf
                @method('DELETE')
                <p>Cette action supprime le dossier et son CV.</p>
                <button class="button danger">Confirmer la suppression</button>
            </form>
        </details>
    </section>
    <section class="panel document">
        <h2>Curriculum vitæ</h2>
        @if($hasCv)
            <div class="actions">
                <a class="button" href="{{ route('personnes.cv', $personne) }}">Ouvrir le PDF</a>
                <a class="button" href="{{ route('personnes.cv', [$personne, 'download' => 1]) }}">Télécharger</a>
            </div>
            <iframe class="pdf" title="Aperçu du CV" src="{{ route('personnes.cv', $personne) }}"></iframe>
        @else
            <p class="muted">Aucun CV disponible pour ce dossier.</p>
        @endif
    </section>
@endsection
