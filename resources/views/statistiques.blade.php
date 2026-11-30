@extends('layout')
@section('title', 'Statistiques')
@section('content')
    <div class="page-heading">
        <div><h1>Statistiques</h1><p class="muted">Indicateurs calculés sur l’ensemble de l’annuaire.</p></div>
        <a class="button" href="{{ route('personnes.index') }}">Retour à l’annuaire</a>
    </div>
    <dl class="metrics" aria-label="Indicateurs globaux">
        <div><dt>Effectif total</dt><dd>{{ $summary['total'] }}</dd></div>
        <div><dt>Moyenne globale</dt><dd>{{ $summary['moyenne'] === null ? '—' : number_format($summary['moyenne'], 2, ',', ' ') . ' / 20' }}</dd></div>
        <div><dt>Meilleure note</dt><dd>{{ $summary['max'] === null ? '—' : number_format($summary['max'], 2, ',', ' ') . ' / 20' }}</dd></div>
        <div><dt>Années représentées</dt><dd>{{ count($yearCounts) }}</dd></div>
    </dl>
    @if($birthYears)
        <div class="chart-grid">
            <section class="panel">
                <h2>Dossiers par année de naissance</h2>
                <div class="chart" aria-hidden="true">{!! $birthYears->renderHtml() !!}</div>
                <table>
                    <thead><tr><th scope="col">Année</th><th scope="col">Dossiers</th></tr></thead>
                    <tbody>@foreach($yearCounts as $year => $count)
                        <tr><th scope="row">{{ $year }}</th><td>{{ $count }}</td></tr>
                    @endforeach</tbody>
                </table>
            </section>
            <section class="panel">
                <h2>Dossiers par mention</h2>
                <div class="chart" aria-hidden="true">{!! $mentions->renderHtml() !!}</div>
                <table>
                    <thead><tr><th scope="col">Mention</th><th scope="col">Dossiers</th><th scope="col">Part</th></tr></thead>
                    <tbody>@foreach($mentionCounts as $mention => $count)
                        <tr><th scope="row">{{ $mention }}</th><td>{{ $count }}</td><td>{{ number_format(100 * $count / max(1, $summary['total']), 1, ',', ' ') }} %</td></tr>
                    @endforeach</tbody>
                </table>
            </section>
        </div>
        @push('scripts')
            <script src="{{ asset('vendor/chart.js/Chart.min.js') }}"></script>
            {!! $birthYears->renderJs() !!}
            {!! $mentions->renderJs() !!}
        @endpush
    @else
        <p class="panel empty">Aucun dossier à analyser.</p>
    @endif
@endsection
