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
            return false;
        }

        $path = 'production-qc/'.$job->public_id.'/'.Str::uuid().'.webp';
        Storage::disk('local')->put($path, $clean);

        DB::table('production_qc_photos')->insert(['production_job_id' => $job->id, 'path' => $path, 'sha256' => $hash, 'size_kb' => (int) ceil(strlen($clean) / 1024), 'uploaded_by_user_id' => $userId, 'created_at' => now()]);

        return true;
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
     * @throws ProductionJobException
     */
    public function together(string $jobPublicId, array $contents, ?int $userId, Closure $step): mixed
    {
        try {
            return DB::transaction(function () use ($jobPublicId, $contents, $userId, $step): mixed {
                foreach ($contents as $photo) {
                    $this->add($jobPublicId, $photo, $userId);
                }

                return $step();
            });
        } catch (ProductionJobException $exception) {
            $this->discardUnrecorded($jobPublicId);

            throw $exception;
        }
    }

    /**
     * Removes the files a rolled-back step had already written: no row points at them.
     */
    private function discardUnrecorded(string $jobPublicId): void
    {
        $recorded = DB::table('production_qc_photos as p')->join('production_jobs as j', 'j.id', '=', 'p.production_job_id')->where('j.public_id', $jobPublicId)->pluck('p.path')->all();
        $disk = Storage::disk('local');
        $disk->delete(array_values(array_diff($disk->files('production-qc/'.$jobPublicId), $recorded)));
    }

    public function count(int $jobId): int
    {
        return DB::table('production_qc_photos')->where('production_job_id', $jobId)->count();
    }
}
