<?php

declare(strict_types=1);

namespace App\Services\Media;

use App\Services\Localization\TurkishText;

/**
 * Descriptive, ASCII file names for uploads ("beyaz-plise-perde-salon.webp"); the user's original name is never reused (ICR-37).
 */
final readonly class SeoFileName
{
    private const string FALLBACK = 'image';

    public function __construct(private TurkishText $text) {}

    public function make(?string $title, string $extension, string $locale = 'tr'): string
    {
        $slug = $title === null ? '' : $this->text->slug($title, $locale);
        $extension = strtr(ltrim($extension, '.'), 'ABCDEFGHIJKLMNOPQRSTUVWXYZ', 'abcdefghijklmnopqrstuvwxyz');

        return ($slug === '' ? self::FALLBACK : $slug).'.'.$extension;
    }
}
