<?php

namespace App\Http\Controllers;

use App\Ai\PersonneQuality;
use App\Ai\PersonnesAi;
use App\Ai\Tools\RechercherPersonneTool;
use App\Models\Personne;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PersonnesAiController extends Controller
{
    public function __construct(private PersonnesAi $ai) {}

    public function index(): View
    {
        return view('personnes.ai', [
            'reviews' => DB::table('personne_ai_reviews')
                ->join('personnes', 'personnes.id', '=', 'personne_ai_reviews.personne_id')
                ->whereColumn('personnes.updated_at', 'personne_ai_reviews.personne_updated_at')
                ->where('personne_ai_reviews.has_warnings', true)
                ->latest('personne_ai_reviews.reviewed_at')
                ->select('personnes.id', 'personnes.nom', 'personnes.prenom', 'personne_ai_reviews.warnings')
                ->paginate(10),
        ]);
    }

    public function search(Request $request, RechercherPersonneTool $tool): View
    {
        $data = $request->validate(['question' => ['required', 'string', 'max:500']]);

        return view('personnes.ai-results', [
            'people' => $this->ask(fn () => $this->ai->search($data['question'], $tool), 'question'),
        ]);
    }

    public function card(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'recto' => ['required_without:verso', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'verso' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $fields = $this->ask(fn () => $this->ai->readCard(array_filter($data)), 'recto');
        if (! $fields) {
            throw ValidationException::withMessages(['recto' => 'Aucune donnée lisible. Essayez une image plus nette.']);
        }

        return redirect()->route('personnes.create')->withInput($fields)
            ->with('success', 'Vérifiez les champs lus sur la carte, puis complétez le dossier avant de l’enregistrer.');
    }

    public function command(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'commande' => ['required_without:audio', 'nullable', 'string', 'max:3000', 'prohibits:audio'],
            'audio' => ['nullable', 'file', 'mimes:mp3,m4a,wav,webm,ogg,mp4,mpga,oga', 'max:10240'],
        ]);

        $fields = $this->ask(function () use ($data): array {
            $text = $data['commande'] ?? $this->ai->transcribe($data['audio']);
            if (trim($text) === '' || mb_strlen($text) > 3000) {
                throw ValidationException::withMessages(['commande' => 'Le texte doit contenir entre 1 et 3 000 caractères.']);
            }

            return $this->ai->parseCommand($text);
        }, 'commande');

        $input = Arr::only($fields, PersonnesAi::FIELDS);
        if ($fields['action'] === 'creer') {
            if (! $input) {
                throw ValidationException::withMessages(['commande' => 'Aucun champ exploitable n’a été trouvé.']);
            }

            return redirect()->route('personnes.create')->withInput($input)
                ->with('success', 'Vérifiez la proposition et confirmez en créant le dossier.');
        }

        unset($input['cin']);
        $personne = Personne::where('cin', $fields['cin_cible'] ?? '')->first();
        if (! $personne || ! $input) {
            throw ValidationException::withMessages(['commande' => 'Indiquez le CIN d’un dossier existant et les champs à modifier.']);
        }

        return redirect()->route('personnes.edit', $personne)->withInput($input)
            ->with('success', 'Vérifiez les modifications proposées et confirmez en enregistrant le dossier.');
    }

    public function review(Request $request, PersonneQuality $quality, ?Personne $personne = null): JsonResponse
    {
        $profile = $request->validate([
            'cin' => ['nullable', 'string', 'max:20'],
            'nom' => ['nullable', 'string', 'max:60'],
            'prenom' => ['nullable', 'string', 'max:60'],
            'email' => ['nullable', 'string', 'max:100'],
            'date_naissance' => ['nullable', 'string', 'max:10'],
        ]);
        $profile = array_filter($profile, fn ($value) => $value !== null && $value !== '');
        if (! $profile) {
            throw ValidationException::withMessages(['nom' => 'Renseignez les informations du dossier à vérifier.']);
        }

        return response()->json([
            'warnings' => $this->ask(fn () => $quality->review($profile, $personne?->getKey()), 'nom'),
        ]);
    }

    private function ask(callable $operation, string $field): mixed
    {
        try {
            return $operation();
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (\Exception $exception) {
            // The upstream error can contain submitted identity data.
            logger()->warning('Échec de la requête IA pour les personnes.', ['type' => $exception::class]);

            throw ValidationException::withMessages([$field => 'Le service IA est indisponible. Vérifiez la configuration ou réessayez.']);
        }
    }
}
