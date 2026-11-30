<?php

namespace App\Console\Commands;

use App\Models\Personne;
use App\Services\CvStorage;
use Illuminate\Console\Command;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use RuntimeException;
use Throwable;

class ImporterAnnuaire extends Command
{
    protected $signature = 'annuaire:importer {base : Nom de la copie MySQL de tp_php}
        {--cv= : Chemin local de la copie du dossier uploads}
        {--apply : Écrire les dossiers valides dans la nouvelle base}';

    protected $description = 'Contrôler ou importer une copie du projet PHP historique';

    public function handle(CvStorage $storage): int
    {
        $database = $this->argument('base');
        $target = DB::connection();
        if ($target->getDriverName() !== 'mysql' || ! preg_match('/\A[A-Za-z0-9_]+\z/', $database)
            || strcasecmp($target->getDatabaseName(), $database) === 0) {
            $this->error('Utilisez une copie MySQL distincte de la base cible.');

            return self::FAILURE;
        }

        $folder = $this->option('cv') ? realpath($this->option('cv')) : null;
        if ($folder === false || ($folder !== null && ! is_dir($folder))) {
            $this->error('Le dossier des CV est introuvable.');

            return self::FAILURE;
        }

        config(['database.connections.legacy_import' => array_replace(
            $target->getConfig(), ['database' => $database, 'url' => null]
        )]);

        $apply = (bool) $this->option('apply');
        $counts = ['éligibles' => 0, 'importés' => 0, 'déjà présents' => 0, 'rejetés' => 0];
        foreach (DB::connection('legacy_import')->table('personne')->lazyById(100) as $row) {
            try {
                $counts[$this->importRow($row, $folder, $apply, $storage)]++;
            } catch (Throwable $error) {
                $counts['rejetés']++;
                $reason = $error::class === RuntimeException::class
                    ? $error->getMessage() : 'erreur de lecture ou d’écriture';
                $this->warn('ID '.(int) $row->id.' — '.$reason);
            }
        }

        $this->line(($apply ? 'Import' : 'Simulation').' — '.collect($counts)
            ->map(fn (int $count, string $label) => "$label : $count")->implode(' · '));

        return $counts['rejetés'] > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function importRow(object $row, ?string $folder, bool $apply, CvStorage $storage): string
    {
        $data = [
            'cin' => strtoupper(trim($row->cin)),
            'nom' => trim($row->nom),
            'prenom' => trim($row->prenom),
            'email' => strtolower(trim($row->email)),
            'telephone' => trim($row->telephone),
            'date_naissance' => $row->date_naissance,
            'moyenne_generale' => $row->moyenne_generale,
        ];
        if ((int) $row->id < 1 || Validator::make($data, [
            'cin' => ['required', 'regex:/\A[A-Z]{1,2}[0-9]{4,8}\z/'],
            'nom' => ['required', 'string', 'max:60'],
            'prenom' => ['required', 'string', 'max:60'],
            'email' => ['required', 'email:rfc', 'max:100'],
            'telephone' => ['required', 'string', 'max:30'],
            'date_naissance' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'moyenne_generale' => ['required', 'numeric', 'between:0,20'],
        ])->fails()) {
            throw new RuntimeException('données historiques invalides');
        }

        $file = $this->legacyCv($row->cv, $folder);
        $record = Personne::query()->whereKey($row->id)
            ->orWhere('cin', $data['cin'])->orWhere('email', $data['email'])->first();
        if ($record !== null) {
            $fields = ['cin', 'nom', 'prenom', 'email', 'telephone'];
            $sameFields = (int) $record->id === (int) $row->id
                && $record->date_naissance->format('Y-m-d') === $data['date_naissance']
                && round((float) $record->moyenne_generale, 2) === round((float) $data['moyenne_generale'], 2)
                && $record->only($fields) === array_intersect_key($data, array_flip($fields));
            $sameFile = $file === null
                ? $record->cv_path === null
                : $record->cv_path !== null && $storage->disk()->exists($record->cv_path)
                    && hash_file('sha256', $file->getPathname()) === hash_file('sha256', $storage->disk()->path($record->cv_path));
            if ($sameFields && $sameFile) {
                return 'déjà présents';
            }

            throw new RuntimeException('conflit d’identifiant, de CIN ou d’e-mail dans la base cible');
        }

        if (! $apply) {
            return 'éligibles';
        }

        $storage->saveWith($file, function (?string $path) use ($data, $row): void {
            $personne = new Personne($data + ['cv_path' => $path]);
            $personne->id = $row->id;
            $personne->created_at = $row->date_creation ? Carbon::parse($row->date_creation) : now();
            $personne->updated_at = $row->date_modification ? Carbon::parse($row->date_modification) : $personne->created_at;
            $personne->save();
        });

        return 'importés';
    }

    private function legacyCv(?string $filename, ?string $folder): ?UploadedFile
    {
        if ($filename === null || $filename === '') {
            return null;
        }

        $path = $folder === null || $filename !== basename($filename)
            ? false : realpath($folder.DIRECTORY_SEPARATOR.$filename);
        if ($path === false || dirname($path) !== $folder || ! is_file($path) || ! is_readable($path)) {
            throw new RuntimeException('CV manquant ou chemin invalide');
        }
        $file = new UploadedFile($path, $filename, null, null, true);
        if (Validator::make(['cv' => $file], ['cv' => ['file', 'mimes:pdf', 'extensions:pdf', 'min:0.001', 'max:3072']])->fails()) {
            throw new RuntimeException('CV historique invalide');
        }

        return $file;
    }
}
