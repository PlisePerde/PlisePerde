<?php

declare(strict_types=1);

namespace App\Services\Reviews;

use App\Enums\ModerationStatus;
use App\Services\Returns\ReturnPhotos;
use App\Settings\ReviewSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Photos of a product review (YRM-09, YRM-10). Only files under the upload field's temporary folder are accepted (a tampered
 * path cannot pull another file in), at most `reviews.max_photos`, each re-encoded as WebP so EXIF position data is gone (YRM-10).
 */
final readonly class ReviewPhotos
{
    private const string TEMPORARY_FOLDER = 'reviews/tmp/';

    public function __construct(private ReturnPhotos $files, private ReviewSettings $settings) {}

    /**
     * The stored file of one photo and whether its review is public, or null for an unknown id.
     *
     * @return array{path: string, approved: bool}|null
     */
    public function find(string $publicId): ?array
    {
        $photo = DB::table('review_photos as p')->join('reviews as r', 'r.id', '=', 'p.review_id')->where('p.public_id', Str::upper($publicId))->first(['p.path', 'r.status']);

        return $photo === null ? null : ['path' => (string) $photo->path, 'approved' => $photo->status === ModerationStatus::Approved->value];
    }

    /**
     * Deletes every photo of a review, files first (KVKK redaction, YRM-50).
     */
    public function purge(int $reviewId): int
    {
        $photos = DB::table('review_photos')->where('review_id', $reviewId)->get(['id', 'path']);

        foreach ($photos as $photo) {
            Storage::disk('local')->delete((string) $photo->path);
        }

        DB::table('review_photos')->whereIn('id', $photos->pluck('id'))->delete();

        return $photos->count();
    }

    /**
     * @param  list<string>  $temporaryPaths
     * @return int number of photos kept
     */
    public function attach(string $reviewPublicId, array $temporaryPaths): int
    {
        $review = DB::table('reviews')->where('public_id', $reviewPublicId)->first(['id']);

        if ($review === null) {
            return 0;
        }

        $allowed = [];

        foreach ($temporaryPaths as $path) {
            if (str_starts_with($path, self::TEMPORARY_FOLDER) && ! str_contains($path, '..') && Storage::disk('local')->exists($path)) {
                $allowed[] = $path;
            }
        }

        $keep = array_slice($allowed, 0, max(0, $this->settings->max_photos));

        foreach (array_diff($allowed, $keep) as $surplus) {
            Storage::disk('local')->delete($surplus);
        }

        $position = 0;

        foreach ($this->files->store($reviewPublicId, $keep, 'reviews') as $final) {
            DB::table('review_photos')->insert(['public_id' => Str::upper((string) Str::ulid()), 'review_id' => $review->id, 'path' => $final, 'position' => ++$position, 'created_at' => now()]);
        }

        return $position;
    }
}
