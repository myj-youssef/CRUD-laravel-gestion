<?php

namespace App\Http\Controllers;

use App\Models\Personne;
use Illuminate\View\View;
use LaravelDaily\LaravelCharts\Classes\LaravelChart;

class DashboardController extends Controller
{
    public function index(): View
    {
        $summary = Personne::query()
            ->selectRaw('COUNT(*) as total, COALESCE(AVG(moyenne_generale), 0) as average, COALESCE(MAX(moyenne_generale), 0) as highest, COALESCE(MIN(moyenne_generale), 0) as lowest')
            ->selectRaw('SUM(CASE WHEN cv_path IS NOT NULL THEN 1 ELSE 0 END) as with_cv')
            ->first();

        $birthChart = new LaravelChart([
            'chart_title' => 'Dossiers par année de naissance',
            'report_type' => 'group_by_date',
            'model' => Personne::class,
            'group_by_field' => 'date_naissance',
            'group_by_period' => 'year',
            'chart_type' => 'bar',
            'chart_color' => '80, 67, 182',
            'aggregate_function' => 'count',
        ]);
        $mentionChart = new LaravelChart([
            'chart_title' => 'Répartition par mention',
            'report_type' => 'group_by_string',
            'model' => Personne::class,
            'group_by_field' => 'mention',
            'chart_type' => 'pie',
            'chart_color' => [
                'Très Bien' => '80, 67, 182, 0.9',
                'Bien' => '78, 119, 190, 0.85',
                'Assez Bien' => '48, 142, 126, 0.85',
                'Passable' => '196, 134, 57, 0.85',
                'Ajourné' => '171, 75, 111, 0.85',
            ],
            'aggregate_function' => 'count',
        ]);

        return view('dashboard', compact('summary', 'birthChart', 'mentionChart'));
    }
}
