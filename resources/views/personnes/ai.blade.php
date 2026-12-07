@extends('layouts.app')

@section('title', 'Assistant IA')

@section('content')
<div class="page-header">
    <div>
        <h1>Assistant IA</h1>
        <p class="subtitle">Rechercher dans l’annuaire, préremplir un dossier ou consulter les vérifications.</p>
    </div>
</div>

<p class="field-hint">Les données soumises sont traitées par le fournisseur IA configuré. Pour une démonstration, utilisez des données fictives.</p>

<div class="form-grid">
    <section class="form-card form-section" aria-labelledby="search-ai-heading">
        <h2 id="search-ai-heading">Rechercher dans l’annuaire</h2>
        <form class="form-group" method="post" action="{{ route('personnes.ai.search') }}">
            @csrf
            <label for="question">Recherche en langage naturel</label>
            <input id="question" name="question" placeholder="Les personnes nées en 1995 avec la mention Bien" maxlength="500" required>
            <div><button type="submit" class="btn">Rechercher</button></div>
        </form>
    </section>

    <section class="form-card form-section" aria-labelledby="ocr-heading">
        <h2 id="ocr-heading">Lire une carte d’identité</h2>
        <form class="form-group" method="post" action="{{ route('personnes.ai.card') }}" enctype="multipart/form-data">
            @csrf
            <p class="field-hint">Ajoutez au moins une face. JPEG, PNG ou WebP, 5 Mo par image.</p>
            <label for="recto">Recto</label>
            <input id="recto" name="recto" type="file" accept="image/jpeg,image/png,image/webp">
            <label for="verso">Verso</label>
            <input id="verso" name="verso" type="file" accept="image/jpeg,image/png,image/webp">
            <div><button type="submit" class="btn">Lire la carte</button></div>
        </form>
    </section>

    <section class="form-card form-section" aria-labelledby="text-command-heading">
        <h2 id="text-command-heading">Commande écrite</h2>
        <form class="form-group" method="post" action="{{ route('personnes.ai.command') }}">
            @csrf
            <label for="commande">Ajout ou modification</label>
            <textarea id="commande" name="commande" rows="4" maxlength="3000" required
                placeholder="Modifie le dossier EE123456. Son nouveau téléphone est le 0612345678."></textarea>
            <div><button type="submit" class="btn">Préparer le dossier</button></div>
        </form>
    </section>

    <section class="form-card form-section" aria-labelledby="audio-command-heading">
        <h2 id="audio-command-heading">Commande vocale</h2>
        <form class="form-group" method="post" action="{{ route('personnes.ai.command') }}" enctype="multipart/form-data">
            @csrf
            <label for="audio">Enregistrement audio</label>
            <input id="audio" name="audio" type="file" accept="audio/*,.webm,.m4a,.mp4" required>
            <p class="field-hint">Dictez l’ajout ou la modification avec le CIN. MP3, M4A, WAV, WebM, OGG ou MP4, 10 Mo maximum.</p>
            <div class="filter-actions">
                <button id="record-audio" class="btn btn-secondary" type="button" hidden>Enregistrer ma voix</button>
                <button type="submit" class="btn">Transcrire et préparer</button>
            </div>
            <span id="audio-status" class="field-hint" role="status"></span>
        </form>
    </section>

    <section class="form-card form-section" aria-labelledby="review-heading">
        <h2 id="review-heading">Dossiers à vérifier</h2>
        @forelse($reviews as $review)
            <div>
                <a href="{{ route('personnes.edit', $review->id) }}">{{ $review->prenom }} {{ $review->nom }}</a>
                <ul class="error-list">
                    @foreach(json_decode($review->warnings, true) as $warning)
                        <li>{{ $warning }}</li>
                    @endforeach
                </ul>
            </div>
        @empty
            <p class="field-hint">Aucun avertissement enregistré.</p>
        @endforelse
        {{ $reviews->links() }}
    </section>
</div>
@endsection


@push('scripts')
<script src="{{ asset('js/personne-audio.js') }}" defer></script>
@endpush
