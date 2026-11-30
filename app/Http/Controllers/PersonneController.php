<?php

namespace App\Http\Controllers;

use App\Http\Requests\AnnuaireRequest;
use App\Http\Requests\PersonneRequest;
use App\Models\Personne;
use App\Services\CvStorage;
use App\Services\Indicateurs;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PersonneController extends Controller
{
    public function __construct(private readonly CvStorage $cvStorage) {}

    public function index(AnnuaireRequest $request, Indicateurs $indicateurs): View
    {
        return view('personnes.index', [
            'personnes' => $request->personnes()->paginate(10)->withQueryString(),
            'filters' => $request->validated(),
            'stats' => $indicateurs->summary(),
            'sorts' => AnnuaireRequest::SORTS,
        ]);
    }

    public function create(): View
    {
        return view('personnes.form', ['personne' => new Personne(['moyenne_generale' => '12.00'])]);
    }

    public function store(PersonneRequest $request): RedirectResponse
    {
        try {
            $personne = $this->cvStorage->saveWith($request->file('cv'), function (?string $path) use ($request): Personne {
                return Personne::create($request->safe()->except('cv') + ['cv_path' => $path]);
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'Ce CIN ou cette adresse e-mail est déjà enregistré.']);
        }

        return to_route('personnes.show', $personne)->with('status', 'Le dossier a été créé.');
    }

    public function show(Personne $personne): View
    {
        return view('personnes.show', ['personne' => $personne, 'hasCv' => $this->hasCv($personne)]);
    }

    public function edit(Personne $personne): View
    {
        return view('personnes.form', ['personne' => $personne, 'hasCv' => $this->hasCv($personne)]);
    }

    public function update(PersonneRequest $request, Personne $personne): RedirectResponse
    {
        try {
            $oldPath = $this->cvStorage->saveWith($request->file('cv'), function (?string $path) use ($request, $personne): ?string {
                $record = Personne::query()->lockForUpdate()->findOrFail($personne->getKey());
                $record->fill($request->safe()->except(['cv', 'cin']));
                $oldPath = null;
                if ($path !== null) {
                    $oldPath = $record->cv_path;
                    $record->cv_path = $path;
                    $this->cvStorage->queueDeletion($oldPath);
                }
                $record->save();

                return $oldPath;
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'Cette adresse e-mail est déjà utilisée.']);
        }
        $this->cvStorage->deletePending($oldPath);

        return to_route('personnes.show', $personne)->with('status', 'Le dossier a été mis à jour.');
    }

    public function destroy(Personne $personne): RedirectResponse
    {
        $path = DB::transaction(function () use ($personne): ?string {
            $record = Personne::query()->lockForUpdate()->findOrFail($personne->getKey());
            $this->cvStorage->queueDeletion($record->cv_path);
            $record->delete();

            return $record->cv_path;
        }, 3);
        $this->cvStorage->deletePending($path);

        return to_route('personnes.index')->with('status', 'Le dossier a été supprimé.');
    }

    public function cv(Request $request, Personne $personne): StreamedResponse
    {
        abort_unless($this->hasCv($personne), 404);

        return $this->cvStorage->disk()->response(
            $personne->cv_path,
            'cv.pdf',
            [
                'Content-Type' => 'application/pdf',
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store',
            ],
            $request->boolean('download') ? 'attachment' : 'inline'
        );
    }

    public function export(AnnuaireRequest $request): StreamedResponse
    {
        return response()->streamDownload(function () use ($request): void {
            $output = fopen('php://output', 'wb');
            try {
                fwrite($output, "\xEF\xBB\xBF");
                fputcsv($output, ['ID', 'CIN', 'Nom', 'Prénom', 'E-mail', 'Téléphone', 'Date de naissance', 'Âge', 'Moyenne (/20)', 'Mention', 'CV', 'Date d’ajout'], ';', '"', '');
                foreach ($request->personnes()->lazy(500) as $personne) {
                    fputcsv($output, [
                        $personne->id,
                        $this->csvText($personne->cin),
                        $this->csvText($personne->nom),
                        $this->csvText($personne->prenom),
                        $this->csvText($personne->email),
                        $this->csvText($personne->telephone),
                        $personne->date_naissance->format('Y-m-d'),
                        $personne->date_naissance->age,
                        number_format((float) $personne->moyenne_generale, 2, ',', ''),
                        $this->csvText($personne->mention),
                        $personne->cv_path === null ? 'Non' : 'Oui',
                        $personne->created_at?->toDateTimeString(),
                    ], ';', '"', '');
                }
            } finally {
                fclose($output);
            }
        }, 'dossiers-'.now()->format('Y-m-d').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function hasCv(Personne $personne): bool
    {
        return $personne->cv_path !== null && $this->cvStorage->disk()->exists($personne->cv_path);
    }

    private function csvText(string $value): string
    {
        return preg_match('/\A[\p{Z}\s]*[=+\-@]|\A[\r\n\t]/u', $value) ? "'".$value : $value;
    }
}
