<?php

namespace App\Http\Controllers;

use App\Ai\Tools\CreerPersonneTool;
use App\Http\Requests\PersonneRequest;
use App\Models\Personne;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PersonneController extends Controller
{
    private const SORTABLE = [
        'date_creation' => 'created_at',
        'nom' => 'nom',
        'cin' => 'cin',
        'date_naissance' => 'date_naissance',
        'moyenne_generale' => 'moyenne_generale',
    ];

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $mention = (string) $request->query('mention', '');
        $sort = (string) $request->query('sort', 'date_creation');
        $direction = strtolower((string) $request->query('dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        $peopleQuery = Personne::query()
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('cin', 'like', "%{$search}%")
                        ->orWhere('nom', 'like', "%{$search}%")
                        ->orWhere('prenom', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('telephone', 'like', "%{$search}%");
                });
            })
            ->when(in_array($mention, Personne::MENTIONS, true), fn (Builder $query) => $query->where('mention', $mention));

        $people = (clone $peopleQuery)
            ->orderBy(self::SORTABLE[$sort] ?? 'created_at', $direction)
            ->orderBy('cin')
            ->paginate(10)
            ->withQueryString();

        $summary = Personne::query()
            ->selectRaw('COUNT(*) as total, COALESCE(AVG(moyenne_generale), 0) as average, COALESCE(MAX(moyenne_generale), 0) as highest, COALESCE(MIN(moyenne_generale), 0) as lowest')
            ->selectRaw('SUM(CASE WHEN cv_path IS NOT NULL THEN 1 ELSE 0 END) as with_cv')
            ->first();

        $mentions = Personne::query()
            ->select('mention', DB::raw('COUNT(*) as total'))
            ->groupBy('mention')
            ->pluck('total', 'mention');

        return view('personnes.index', compact('people', 'search', 'mention', 'sort', 'direction', 'summary', 'mentions'));
    }

    public function create(): View
    {
        return view('personnes.form', ['personne' => new Personne]);
    }

    public function store(PersonneRequest $request, CreerPersonneTool $creerPersonne): RedirectResponse
    {
        $validated = $request->validated();
        $file = $request->file('cv');
        unset($validated['cv']);
        $validated['mention'] = Personne::mentionFor((float) $validated['moyenne_generale']);

        $cvPath = $file?->store('cvs', 'local');
        if ($file && $cvPath === false) {
            return back()->withInput()->withErrors(['cv' => 'Le stockage du CV a échoué.']);
        }

        try {
            $personne = DB::transaction(function () use ($validated, $cvPath, $creerPersonne): Personne {
                $validated['cv_path'] = $cvPath;

                return $creerPersonne->handle($validated);
            });
        } catch (\Throwable $exception) {
            if ($cvPath) {
                Storage::disk('local')->delete($cvPath);
            }
            throw $exception;
        }

        return redirect()->route('personnes.show', $personne)->with('success', 'Le dossier a été créé.');
    }

    public function show(Personne $personne): View
    {
        return view('personnes.show', compact('personne'));
    }

    public function edit(Personne $personne): View
    {
        return view('personnes.form', compact('personne'));
    }

    public function update(PersonneRequest $request, Personne $personne): RedirectResponse
    {
        $validated = $request->validated();
        $validated['cin'] = $personne->cin;
        $file = $request->file('cv');
        unset($validated['cv']);
        $validated['mention'] = Personne::mentionFor((float) $validated['moyenne_generale']);

        $newCvPath = $file?->store('cvs', 'local');
        if ($file && $newCvPath === false) {
            return back()->withInput()->withErrors(['cv' => 'Le stockage du CV a échoué.']);
        }

        $oldCvPath = $personne->cv_path;
        try {
            DB::transaction(function () use ($personne, $validated, $newCvPath): void {
                if ($newCvPath) {
                    $validated['cv_path'] = $newCvPath;
                }
                $personne->update($validated);
            });
        } catch (\Throwable $exception) {
            if ($newCvPath) {
                Storage::disk('local')->delete($newCvPath);
            }
            throw $exception;
        }

        if ($newCvPath && $oldCvPath) {
            Storage::disk('local')->delete($oldCvPath);
        }

        return redirect()->route('personnes.show', $personne)->with('success', 'Le dossier a été mis à jour.');
    }

    public function destroy(Personne $personne): RedirectResponse
    {
        $cvPath = $personne->cv_path;
        $personne->delete();
        if ($cvPath) {
            Storage::disk('local')->delete($cvPath);
        }

        return redirect()->route('personnes.index')->with('success', 'Le dossier a été supprimé.');
    }
}
