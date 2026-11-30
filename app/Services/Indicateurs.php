<?php

namespace App\Services;

use App\Models\Personne;

class Indicateurs
{
    public function summary(): array
    {
        $row = Personne::query()->selectRaw(
            'COUNT(*) AS effectif, AVG(moyenne_generale) AS moyenne,
            MIN(moyenne_generale) AS minimum, MAX(moyenne_generale) AS maximum,
            SUM(CASE WHEN moyenne_generale >= 10 THEN 1 ELSE 0 END) AS admis,
            SUM(CASE WHEN cv_path IS NOT NULL THEN 1 ELSE 0 END) AS avec_cv'
        )->firstOrFail();
        $total = (int) $row->effectif;

        return [
            'total' => $total,
            'moyenne' => $row->moyenne === null ? null : round((float) $row->moyenne, 2),
            'min' => $row->minimum,
            'max' => $row->maximum,
            'taux' => $total > 0 ? round(100 * $row->admis / $total, 1) : null,
            'cv' => (int) $row->avec_cv,
        ];
    }
}
