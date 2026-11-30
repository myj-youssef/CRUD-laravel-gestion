<?php

namespace App\Http\Controllers;

use App\Models\Personne;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public function __invoke(Request $request): StreamedResponse
    {
        $search = trim((string) $request->query('q', ''));
        $mention = (string) $request->query('mention', '');

        $query = Personne::query()
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('cin', 'like', "%{$search}%")
                        ->orWhere('nom', 'like', "%{$search}%")
                        ->orWhere('prenom', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('telephone', 'like', "%{$search}%");
                });
            })
            ->when(in_array($mention, Personne::MENTIONS, true), fn (Builder $query) => $query->where('mention', $mention))
            ->orderBy('nom')
            ->orderBy('cin');

        return response()->streamDownload(function () use ($query): void {
            $output = fopen('php://output', 'w');
            if ($output === false) {
                throw new \RuntimeException('Impossible d’ouvrir le flux CSV.');
            }

            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['CIN', 'Nom', 'Prénom', 'Email', 'Téléphone', 'Date de naissance', 'Âge', 'Moyenne /20', 'Mention'], ';');

            $query->chunkById(500, function ($people) use ($output): void {
                foreach ($people as $personne) {
                    fputcsv($output, [
                        $personne->cin,
                        $personne->nom,
                        $personne->prenom,
                        $personne->email,
                        $personne->telephone,
                        $personne->date_naissance->format('Y-m-d'),
                        $personne->age,
                        number_format((float) $personne->moyenne_generale, 2, ',', ''),
                        $personne->mention,
                    ], ';');
                }
            });

            fclose($output);
        }, 'export_personnes_'.now()->format('Y-m-d_His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
