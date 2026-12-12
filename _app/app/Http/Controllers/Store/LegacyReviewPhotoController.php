<?php

declare(strict_types=1);

namespace App\Http\Controllers\Store;

use App\Services\Reviews\ReviewPhotos;
use Illuminate\Http\RedirectResponse;

/**
 * The old address of a review photo (/review-photos/{id}) moves for good to its readable one (/media/reviews/{name}.webp).
 */
final readonly class LegacyReviewPhotoController
{
    public function __construct(private ReviewPhotos $photos) {}

    public function __invoke(string $publicId): RedirectResponse
    {
        $fileName = $this->photos->fileNameOfId($publicId);
        abort_if($fileName === null, 404);

        return redirect()->route('review.photo', ['fileName' => $fileName], 301);
    }
}
