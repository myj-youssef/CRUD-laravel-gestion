@extends('layouts.app')

@section('title', 'Statistiques')

@section('content')
<div class="page-header"><div><h1>Statistiques &amp; graphiques</h1><p class="subtitle">Indicateurs généraux et répartition par naissance et résultats.</p></div></div>
<div class="kpi-grid">
    <div class="kpi-card"><span class="kpi-label">Effectif total</span><strong class="kpi-value">{{ $summary->total }}</strong></div>
    <div class="kpi-card"><span class="kpi-label">Moyenne générale</span><strong class="kpi-value">{{ number_format((float) $summary->average, 2) }} <small>/20</small></strong></div>
    <div class="kpi-card"><span class="kpi-label">Meilleure note</span><strong class="kpi-value">{{ number_format((float) $summary->highest, 2) }} <small>/20</small></strong></div>
    <div class="kpi-card"><span class="kpi-label">Dossiers avec CV</span><strong class="kpi-value">{{ $summary->with_cv ?? 0 }}</strong></div>
</div>
<div class="analytics-grid">
    <section class="chart-card"><h2>📅 Année de naissance</h2>{!! $birthChart->renderHtml() !!}</section>
    <section class="chart-card"><h2>🎓 Mentions académiques</h2>{!! $mentionChart->renderHtml() !!}</section>
</div>
@push('scripts')
{!! $birthChart->renderChartJsLibrary() !!}
{!! $birthChart->renderJs() !!}
{!! $mentionChart->renderJs() !!}
@endpush
@endsection
