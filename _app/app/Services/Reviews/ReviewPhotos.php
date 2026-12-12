<?php

declare(strict_types=1);

namespace App\Services\Reviews;

use App\Enums\ModerationStatus;
use App\Services\Localization\Locales;
use App\Services\Media\SeoFileName;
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

    public function __construct(private ReturnPhotos $files, private ReviewSettings $settings, private SeoFileName $names) {}

    /**
     * The readable file name of the address of a photo that was uploaded with the old id address: the new name of the id, if it has one.
     */
    public function fileNameOfId(string $publicId): ?string
    {
        $name = DB::table('review_photos')->where('public_id', Str::upper($publicId))->value('file_name');

        return is_string($name) ? $name : null;
    }

    /**
     * The stored file of one photo (by the file name of its address) and whether its review is public, or null for an unknown name.
     *
     * @return array{path: string, approved: bool}|null
     */
    public function find(string $fileName): ?array
    {
        $photo = DB::table('review_photos as p')->join('reviews as r', 'r.id', '=', 'p.review_id')->where('p.file_name', $fileName)->first(['p.path', 'r.status']);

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
        $review = DB::table('reviews')->where('public_id', $reviewPublicId)->first(['id', 'product_id', 'locale']);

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
            DB::table('review_photos')->insert(['public_id' => Str::upper((string) Str::ulid()), 'file_name' => $this->freeName((int) $review->product_id, (string) $review->locale), 'review_id' => $review->id, 'path' => $final, 'position' => ++$position, 'created_at' => now()]);
        }

        return $position;
    }

    /**
     * "beyaz-plise-perde-musteri-fotografi.webp"; a taken name gets a number ("…-2.webp"), so two photos never share an address.
     */
    private function freeName(int $productId, string $locale): string
    {
        $name = DB::table('product_translations')->where('product_id', $productId)->whereIn('locale', array_unique([$locale, app(Locales::class)->default()->code]))
            ->orderByRaw('CASE WHEN locale = ? THEN 0 ELSE 1 END', [$locale])->value('name');
        $word = (string) trans('product_reviews.photo_file_word', [], $locale);
        $base = pathinfo($this->names->make(trim((string) $name.' '.$word), 'webp', $locale), PATHINFO_FILENAME);
        $candidate = $base.'.webp';

        for ($number = 2; DB::table('review_photos')->where('file_name', $candidate)->exists(); $number++) {
            $candidate = $base.'-'.$number.'.webp';
        }

        return $candidate;
    }
}
