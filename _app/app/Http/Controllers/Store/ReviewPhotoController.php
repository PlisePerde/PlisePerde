<?php

declare(strict_types=1);

namespace App\Http\Controllers\Store;

use App\Models\User;
use App\Services\Identity\AuthGuards;
use App\Services\Reviews\ReviewPhotos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Serves a review photo from the private disk: to everyone once the review is approved, before that only to staff who
 * moderate reviews (YRM-09). Anything else is 404, so the existence of pending photos is not revealed.
 */
final readonly class ReviewPhotoController
{
    /** A photo rejected later must leave shared caches quickly, so the public lifetime is short (YRM-09). */
    private const int PUBLIC_MAX_AGE_SECONDS = 300;

    public function __construct(private ReviewPhotos $photos) {}

    public function __invoke(Request $request, string $publicId): Response
    {
        $photo = $this->photos->find($publicId);
        abort_if($photo === null, 404);

        $approved = $photo['approved'];
        $user = $request->user(AuthGuards::STAFF);
        abort_unless($approved || ($user instanceof User && $user->can('moderate_reviews')), 404);

        $disk = Storage::disk(config()->string('reviews.photo_disk'));
        abort_unless($disk->exists($photo['path']), 404);

        return $disk->response($photo['path'], null, ['Cache-Control' => $approved ? 'public, max-age='.self::PUBLIC_MAX_AGE_SECONDS : 'private, no-store']);
    }
}
