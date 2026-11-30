@extends('layouts.app')

@section('title', 'Statistiques')

@section('content')
<div class="page-header"><div><h1>Statistiques</h1><p class="subtitle">Résultats et répartition des dossiers de l’annuaire.</p></div></div>
<div class="kpi-grid">
    <div class="kpi-card"><span class="kpi-label">Effectif total</span><strong class="kpi-value">{{ $summary->total }}</strong></div>
    <div class="kpi-card"><span class="kpi-label">Moyenne générale</span><strong class="kpi-value">{{ number_format((float) $summary->average, 2) }} <small>/20</small></strong></div>
    <div class="kpi-card"><span class="kpi-label">Meilleure note</span><strong class="kpi-value">{{ number_format((float) $summary->highest, 2) }} <small>/20</small></strong></div>
    <div class="kpi-card"><span class="kpi-label">Dossiers avec CV</span><strong class="kpi-value">{{ $summary->with_cv ?? 0 }}</strong></div>
</div>
<div class="analytics-grid">
    <section class="chart-card">
        <h2>Dossiers par année de naissance</h2>
        <div class="chart-area">{!! $birthChart->renderHtml() !!}</div>
    </section>
    <section class="chart-card">
        <h2>Répartition par mention</h2>
        <div class="chart-area">{!! $mentionChart->renderHtml() !!}</div>
    </section>
</div>
@push('scripts')
{!! $birthChart->renderChartJsLibrary() !!}
<script>
    if (window.Chart) {
        Chart.defaults.global.maintainAspectRatio = false;
    }
</script>
{!! $birthChart->renderJs() !!}
{!! $mentionChart->renderJs() !!}
@endpush
@endsection
