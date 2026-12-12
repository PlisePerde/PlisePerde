<?php

declare(strict_types=1);

namespace App\Services\Production;

use App\Exceptions\Production\ProductionJobException;
use App\Services\Security\ImageReencoder;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Throwable;

/**
 * Photos the workshop attaches to a quality-control result (URT-19). Every photo is re-encoded (no EXIF reaches the disk),
 * stored privately under a random name and counted once by content, so a retried upload adds nothing.
 */
final readonly class QcPhotos
{
    public function __construct(private ImageReencoder $images) {}

    /**
     * @param  string  $contents  the raw bytes of the uploaded file
     *
     * @throws ProductionJobException
     */
    public function add(string $jobPublicId, string $contents, ?int $userId): bool
    {
        return $this->store($jobPublicId, $contents, $userId) !== null;
    }

    /**
     * @return string|null the stored path; null when the same content is already attached
     */
    private function store(string $jobPublicId, string $contents, ?int $userId): ?string
    {
        $job = DB::table('production_jobs')->where('public_id', $jobPublicId)->first(['id', 'public_id']);

        if ($job === null) {
            throw ProductionJobException::notFound($jobPublicId);
        }

        try {
            $clean = $this->images->toWebp($contents);
        } catch (InvalidArgumentException) {
            throw ProductionJobException::photoInvalid();
        }

        $hash = hash('sha256', $clean);

        if (DB::table('production_qc_photos')->where('production_job_id', $job->id)->where('sha256', $hash)->exists()) {
            return null;
        }

        $path = 'production-qc/'.$job->public_id.'/'.Str::uuid().'.webp';
        Storage::disk('local')->put($path, $clean);

        DB::table('production_qc_photos')->insert(['production_job_id' => $job->id, 'path' => $path, 'sha256' => $hash, 'size_kb' => (int) ceil(strlen($clean) / 1024), 'uploaded_by_user_id' => $userId, 'created_at' => now()]);

        return $path;
    }

    /**
     * Stores the photos and runs the step they belong to as one unit: when either is refused, neither a row nor a file stays.
     *
     * @template T
     *
     * @param  list<string>  $contents  the raw bytes of the uploaded files
     * @param  Closure(): T  $step
     * @return T
     *
     * @throws Throwable
     */
    public function together(string $jobPublicId, array $contents, ?int $userId, Closure $step): mixed
    {
        $written = [];

        try {
            return DB::transaction(function () use ($jobPublicId, $contents, $userId, $step, &$written): mixed {
                foreach ($contents as $photo) {
                    $path = $this->store($jobPublicId, $photo, $userId);

                    if ($path !== null) {
                        $written[] = $path;
                    }
                }

                return $step();
            });
        } catch (Throwable $exception) {
            // The rolled-back rows are gone; the files this call wrote (and only those) go with them.
            Storage::disk('local')->delete($written);

            throw $exception;
        }
    }

    public function count(int $jobId): int
    {
        return DB::table('production_qc_photos')->where('production_job_id', $jobId)->count();
    }
}
