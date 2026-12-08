<?php

declare(strict_types=1);

namespace App\Rules;

use App\Services\Media\ImageUploadPolicy;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * The panel's check of one uploaded catalogue or library picture (ICR-36). An already stored file (a string state) passes.
 */
final readonly class PublicImage implements ValidationRule
{
    private const int PIXELS_PER_MEGAPIXEL = 1_000_000;

    public function __construct(private ImageUploadPolicy $policy) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof TemporaryUploadedFile) {
            return;
        }

        if (! $this->policy->acceptsContents($value->getRealPath())) {
            $fail((string) __('media_admin.upload_type_refused'));
        } elseif (! $this->policy->withinPixelLimit($value->getRealPath())) {
            $fail((string) __('media_admin.upload_pixels_refused', ['megapixels' => intdiv(config()->integer('uploads.image_max_pixels'), self::PIXELS_PER_MEGAPIXEL)]));
        }
    }
}
