<?php

namespace App\Services;

use App\Models\Personne;
use Closure;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class CvStorage
{
    public function disk(): FilesystemAdapter
    {
        return Storage::disk('local');
    }

    public function saveWith(?UploadedFile $file, Closure $persist): mixed
    {
        $path = $file?->store('cv', 'local');
        if ($path === false) {
            throw new RuntimeException('Le CV n’a pas pu être enregistré.');
        }

        try {
            return DB::transaction(fn () => $persist($path), 3);
        } catch (Throwable $exception) {
            if ($path !== null) {
                try {
                    if (Personne::where('cv_path', $path)->doesntExist()) {
                        $this->queueDeletion($path);
                        $this->deletePending($path);
                    }
                } catch (Throwable $cleanupError) {
                    report($cleanupError);
                }
            }
            throw $exception;
        }
    }

    public function queueDeletion(?string $path): void
    {
        if ($path !== null) {
            DB::table('pending_cv_deletions')->insertOrIgnore(['path' => $path]);
        }
    }

    public function deletePending(?string $path): void
    {
        if ($path === null) {
            return;
        }
        try {
            if (Personne::where('cv_path', $path)->doesntExist() && $this->disk()->delete($path)) {
                DB::table('pending_cv_deletions')->where('path', $path)->delete();
            }
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
