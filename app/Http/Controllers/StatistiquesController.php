<?php

namespace App\Http\Controllers;

use App\Models\Personne;
use App\Services\Indicateurs;
use Illuminate\View\View;
use LaravelDaily\LaravelCharts\Classes\LaravelChart;

class StatistiquesController extends Controller
{
    public function __invoke(Indicateurs $indicateurs): View
    {
        $summary = $indicateurs->summary();
        $birthYears = $mentions = null;
        $yearCounts = collect();
        $mentionCounts = array_fill_keys(Personne::MENTIONS, 0);
        if ($summary['total'] > 0) {
            $common = ['model' => Personne::class, 'chart_type' => 'bar', 'aggregate_function' => 'count'];

            $birthYears = new LaravelChart($common + [
                'chart_title' => 'Dossiers par année de naissance',
                'report_type' => 'group_by_date',
                'group_by_field' => 'date_naissance',
                'group_by_period' => 'year',
                'chart_color' => '15, 117, 109',
            ]);
            $mentions = new LaravelChart($common + [
                'chart_title' => 'Dossiers par mention',
                'report_type' => 'group_by_string',
                'group_by_field' => 'mention',
                'chart_color' => '54, 100, 151',
            ]);

            $yearCounts = $birthYears->getDatasets()[0]['data'];
            $mentionCounts = array_replace($mentionCounts, $mentions->getDatasets()[0]['data']->all());
        }

        return view('statistiques', compact('summary', 'birthYears', 'mentions', 'yearCounts', 'mentionCounts'));
    }
}
