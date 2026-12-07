<?php

namespace App\Jobs;

use App\Ai\PersonneQuality;
use App\Models\Personne;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

class AuditerPersonnes implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $timeout = 60;

    public int $uniqueFor = 900;

    public int $tries = 1;

    public function handle(PersonneQuality $quality): void
    {
        if (! config('personnes-ai.audit_enabled')) {
            return;
        }

        $people = Personne::query()
            ->whereNotExists(fn (Builder $review) => $review->from('personne_ai_reviews')
                ->whereColumn('personne_ai_reviews.personne_id', 'personnes.id')
                ->where(function (Builder $date): void {
                    $date->whereColumn('personne_ai_reviews.personne_updated_at', 'personnes.updated_at')
                        ->orWhere(fn (Builder $bothNull) => $bothNull->whereNull('personne_ai_reviews.personne_updated_at')
                            ->whereNull('personnes.updated_at'));
                }))
            ->latest('id')
            ->limit(1)
            ->get();

        foreach ($people as $personne) {
            $version = $personne->getRawOriginal('updated_at');
            try {
                $warnings = $quality->review(PersonneQuality::profile($personne), $personne->id);
            } catch (\Exception $exception) {
                logger()->warning('Analyse IA des dossiers interrompue.', ['type' => $exception::class]);

                return;
            }

            DB::transaction(function () use ($personne, $version, $warnings): void {
                $current = Personne::query()->lockForUpdate()->find($personne->id);
                if (! $current || $current->getRawOriginal('updated_at') !== $version) {
                    return;
                }

                DB::table('personne_ai_reviews')->upsert([[
                    'personne_id' => $personne->id,
                    'personne_updated_at' => $version,
                    'reviewed_at' => now(),
                    'has_warnings' => $warnings !== [],
                    'warnings' => json_encode($warnings, JSON_THROW_ON_ERROR),
                ]], ['personne_id'], ['personne_updated_at', 'reviewed_at', 'has_warnings', 'warnings']);
            });
        }
    }
}
